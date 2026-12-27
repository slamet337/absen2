<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\AttendanceSession;
use App\Models\Room;
use App\Models\Student;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QrAttendanceController extends Controller
{
    public function __construct(private readonly QrCodeService $qrCodeService) {}

    /**
     * Panel Panitia (Admin/Petugas): Buat & kelola QR Absen berwaktu (menit).
     */
    public function manage(Request $request): View
    {
        $user = $request->user();
        $activeActivity = Activity::active()->latest('id')->first();
        $maxSessions = $activeActivity
            ? min((int) $activeActivity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT)
            : AttendanceSession::MAX_SESSIONS_LIMIT;

        $sessions = $activeActivity
            ? AttendanceSession::where('activity_id', $activeActivity->id)
                ->where('session_number', '<=', $maxSessions)
                ->orderBy('session_number')
                ->get()
            : collect();

        $rooms = Room::with('location')
            ->when($user->isPetugas(), fn ($q) => $q->where('id', $user->room_id ?? 0))
            ->orderBy('code')
            ->get();

        $tokensQuery = AttendanceQrToken::with(['room.location', 'activity', 'session', 'creator'])
            ->latest('id');

        if ($activeActivity) {
            $tokensQuery->where('activity_id', $activeActivity->id);
        }

        if ($user->isPetugas()) {
            $tokensQuery->where('room_id', $user->room_id ?? 0);
        }

        $recentTokens = $tokensQuery->limit(30)->get();
        $activeTokens = $recentTokens->filter(fn (AttendanceQrToken $t) => $t->isActive())->values();

        return view('qr.manage', [
            'title' => 'QR Absen Panitia',
            'activeActivity' => $activeActivity,
            'isPkkmbActive' => (bool) $activeActivity?->isPkkmb(),
            'sessions' => $sessions,
            'rooms' => $rooms,
            'activeTokens' => $activeTokens,
            'recentTokens' => $recentTokens,
            'maxSessions' => $maxSessions,
        ]);
    }

    /**
     * Generate QR token baru dengan batas waktu (dalam menit).
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $activeActivity = Activity::active()->latest('id')->first();

        if (! $activeActivity) {
            return redirect()->route('qr-absen.manage')->with('swal', [
                'title' => 'Belum Ada Kegiatan Aktif',
                'text' => 'Aktifkan kegiatan terlebih dahulu sebelum membuat QR Absen.',
                'icon' => 'error',
            ]);
        }

        $maxSessions = min((int) $activeActivity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT);
        $scope = (string) $request->input('scope', AttendanceQrToken::SCOPE_ROOM);

        if ($scope === AttendanceQrToken::SCOPE_ALL && $user->isPetugas()) {
            return redirect()->route('blocked');
        }

        $validated = $request->validate([
            'scope' => ['nullable', Rule::in([AttendanceQrToken::SCOPE_ROOM, AttendanceQrToken::SCOPE_ALL])],
            'room_id' => [
                Rule::requiredIf($scope !== AttendanceQrToken::SCOPE_ALL),
                'nullable',
                'exists:rooms,id',
            ],
            'session_number' => ['required', 'integer', 'min:1', 'max:' . $maxSessions],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'require_gps' => ['nullable', 'boolean'],
        ], [
            'room_id.required' => 'Pilih ruangan terlebih dahulu.',
            'session_number.max' => "Sesi absen maksimal sampai Sesi {$maxSessions}.",
            'duration_minutes.min' => 'Durasi minimal 1 menit.',
            'duration_minutes.max' => 'Durasi maksimal 180 menit (3 jam).',
        ]);

        $scope = $validated['scope'] ?? AttendanceQrToken::SCOPE_ROOM;
        $sessionNumber = (int) $validated['session_number'];
        $isPkkmb = $activeActivity->isPkkmb();

        $session = AttendanceSession::where('activity_id', $activeActivity->id)
            ->where('session_number', $sessionNumber)
            ->first();

        if ($session && ! $session->is_open && ! $user->isAdmin()) {
            return redirect()->route('qr-absen.manage')->with('swal', [
                'title' => 'Sesi Ditutup!',
                'text' => "Sesi {$sessionNumber} ({$session->name}) sedang ditutup.",
                'icon' => 'error',
            ]);
        }

        if ($scope === AttendanceQrToken::SCOPE_ALL) {
            // Pada PKKMB: Sesi 1 QR bersama hanya untuk ONLINE (tetap berwaktu).
            // Sesi 2-4 QR bersama dipakai bersamaan oleh OFFLINE & ONLINE.
            $mode = ($isPkkmb && $sessionNumber === 1)
                ? Room::MODE_ONLINE
                : AttendanceQrToken::MODE_HYBRID;

            $requireGps = $mode === Room::MODE_ONLINE
                ? false
                : $request->boolean('require_gps', false);

            // Nonaktifkan QR bersama sebelumnya untuk sesi yang sama
            AttendanceQrToken::where('activity_id', $activeActivity->id)
                ->where('scope', AttendanceQrToken::SCOPE_ALL)
                ->where('session_number', $sessionNumber)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->update(['revoked_at' => now()]);

            $token = AttendanceQrToken::create([
                'activity_id' => $activeActivity->id,
                'scope' => AttendanceQrToken::SCOPE_ALL,
                'room_id' => null,
                'attendance_session_id' => $session?->id,
                'session_number' => $sessionNumber,
                'mode' => $mode,
                'token' => Str::random(40),
                'duration_minutes' => (int) $validated['duration_minutes'],
                'require_gps' => $requireGps,
                'expires_at' => now()->addMinutes((int) $validated['duration_minutes']),
                'created_by' => $user->id,
            ]);

            return redirect()->route('qr-absen.display', $token);
        }

        if ($user->isPetugas() && (! $user->room_id || (int) $validated['room_id'] !== (int) $user->room_id)) {
            return redirect()->route('blocked');
        }

        $room = Room::with('location')->findOrFail($validated['room_id']);
        $mode = $room->modeToday($activeActivity);

        if ($isPkkmb && $sessionNumber === 1 && $mode === Room::MODE_OFFLINE) {
            return redirect()->route('qr-absen.manage')->with('swal', [
                'title' => 'Sesi 1 Offline Via Registrasi',
                'text' => 'Pada kegiatan PKKMB, Sesi 1 Offline dicatat oleh panitia/petugas di menu Registrasi (scan ID Card / input NIM). QR Absen Offline digunakan untuk Sesi 2–4.',
                'icon' => 'warning',
            ]);
        }

        // Nonaktifkan QR aktif sebelumnya untuk ruangan + sesi yang sama
        AttendanceQrToken::where('activity_id', $activeActivity->id)
            ->where('scope', AttendanceQrToken::SCOPE_ROOM)
            ->where('room_id', $room->id)
            ->where('session_number', $sessionNumber)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->update(['revoked_at' => now()]);

        // Sesi Online (Zoom/Meet) tidak membutuhkan validasi radius GPS
        $requireGps = $mode === Room::MODE_OFFLINE
            ? $request->boolean('require_gps', false)
            : false;

        $token = AttendanceQrToken::create([
            'activity_id' => $activeActivity->id,
            'scope' => AttendanceQrToken::SCOPE_ROOM,
            'room_id' => $room->id,
            'attendance_session_id' => $session?->id,
            'session_number' => $sessionNumber,
            'mode' => $mode,
            'token' => Str::random(40),
            'duration_minutes' => (int) $validated['duration_minutes'],
            'require_gps' => $requireGps,
            'expires_at' => now()->addMinutes((int) $validated['duration_minutes']),
            'created_by' => $user->id,
        ]);

        return redirect()->route('qr-absen.display', $token);
    }

    /**
     * Halaman proyeksi QR Code besar + countdown live untuk ditampilkan panitia.
     */
    public function display(Request $request, AttendanceQrToken $qrToken): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isPetugas() && ($qrToken->isGlobal() || (int) $qrToken->room_id !== (int) $user->room_id)) {
            return redirect()->route('blocked');
        }

        $qrToken->load(['activity', 'room.location', 'session', 'creator']);
        $scanUrl = route('qr-absen.scan', ['token' => $qrToken->token]);
        $qrCode = $this->qrCodeService->generateDataUri($scanUrl, 360);

        $attendees = Attendance::with(['student.room', 'room'])
            ->where('activity_id', $qrToken->activity_id)
            ->when(! $qrToken->isGlobal(), fn ($q) => $q->where('room_id', $qrToken->room_id))
            ->where('session_number', $qrToken->session_number)
            ->whereDate('attendance_date', $qrToken->created_at->toDateString())
            ->latest('registered_at')
            ->get();

        return view('qr.display', [
            'title' => 'Tampilkan QR Absen',
            'qrToken' => $qrToken,
            'scanUrl' => $scanUrl,
            'qrCode' => $qrCode,
            'attendees' => $attendees,
        ]);
    }

    /**
     * Endpoint JSON live status countdown & daftar mahasiswa yang sudah scan.
     */
    public function status(Request $request, AttendanceQrToken $qrToken): JsonResponse
    {
        $user = $request->user();

        if ($user->isPetugas() && ($qrToken->isGlobal() || (int) $qrToken->room_id !== (int) $user->room_id)) {
            abort(403);
        }

        $attendees = Attendance::with(['student.room', 'room'])
            ->where('activity_id', $qrToken->activity_id)
            ->when(! $qrToken->isGlobal(), fn ($q) => $q->where('room_id', $qrToken->room_id))
            ->where('session_number', $qrToken->session_number)
            ->whereDate('attendance_date', $qrToken->created_at->toDateString())
            ->latest('registered_at')
            ->get()
            ->map(function (Attendance $a) {
                $notes = (string) ($a->notes ?? '');
                $mode = str_contains($notes, '(ONLINE)')
                    ? 'ONLINE'
                    : (str_contains($notes, '(OFFLINE)') ? 'OFFLINE' : null);

                return [
                    'nim' => $a->student?->nim,
                    'name' => $a->student?->name,
                    'room_code' => $a->room?->code ?? $a->student?->room?->code,
                    'mode' => $mode,
                    'time' => $a->registered_at?->format('H:i:s'),
                    'distance' => $a->distance_meters,
                ];
            });

        return response()->json([
            'active' => $qrToken->isActive(),
            'revoked' => $qrToken->isRevoked(),
            'expired' => $qrToken->isExpired(),
            'remaining_seconds' => $qrToken->remainingSeconds(),
            'scanned_count' => $attendees->count(),
            'attendees' => $attendees,
        ]);
    }

    /**
     * Tutup / batalkan QR Absen lebih awal.
     */
    public function revoke(Request $request, AttendanceQrToken $qrToken): RedirectResponse
    {
        $user = $request->user();

        if ($user->isPetugas() && ($qrToken->isGlobal() || (int) $qrToken->room_id !== (int) $user->room_id)) {
            return redirect()->route('blocked');
        }

        $qrToken->update(['revoked_at' => now()]);

        return redirect()->route('qr-absen.manage')->with('swal', [
            'title' => 'QR Ditutup',
            'text' => 'QR Absen berhasil dinonaktifkan dan tidak dapat lagi dipindai.',
            'icon' => 'info',
        ]);
    }

    /**
     * Halaman Scan QR Absen khusus Mahasiswa.
     */
    public function scan(Request $request): View
    {
        $user = $request->user();
        $student = $user->student()->with(['room.location', 'room.activity', 'faculty', 'studyProgram'])->firstOrFail();
        $activeActivity = Activity::active()->latest('id')->first();

        $isPsdkuOnlineOnly = $student->isPsdkuOnlineOnly($activeActivity);
        $rotationSchedule = $student->room ? $student->room->rotationSchedule($activeActivity, $student) : [];
        $todayMode = $student->room ? $student->room->modeToday($activeActivity, $student) : null;
        $shiftGroup = $student->room?->resolvedShiftGroup();

        $activeSessions = collect();
        $activityAttendancesBySession = collect();

        if ($activeActivity) {
            $maxSessions = min((int) $activeActivity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT);
            $activeSessions = AttendanceSession::where('activity_id', $activeActivity->id)
                ->where('session_number', '<=', $maxSessions)
                ->orderBy('session_number')
                ->get();

            $activityAttendancesBySession = Attendance::where('student_id', $student->id)
                ->where('activity_id', $activeActivity->id)
                ->orderByDesc('registered_at')
                ->get()
                ->keyBy('session_number');
        }

        $todayAttendances = $activeActivity
            ? Attendance::where('student_id', $student->id)
                ->where('activity_id', $activeActivity->id)
                ->whereDate('attendance_date', today())
                ->orderBy('session_number')
                ->get()
            : collect();

        // Jika QR dibuka langsung lewat kamera HP (?token=...), tampilkan pratinjau untuk konfirmasi POST
        $prefillToken = $this->extractToken((string) $request->query('token', ''));
        $previewQr = null;
        $previewError = null;
        $previewStudentMode = null;

        if ($prefillToken !== '') {
            $found = AttendanceQrToken::with(['activity', 'room.location', 'session'])
                ->where('token', $prefillToken)
                ->first();

            if (! $found) {
                $previewError = 'QR Absen tidak valid atau tidak ditemukan.';
            } elseif ($found->isRevoked()) {
                $previewError = 'QR Absen sudah ditutup oleh panitia.';
            } elseif ($found->isExpired()) {
                $previewError = 'QR Absen sudah kedaluwarsa (melebihi batas waktu menit panitia).';
            } elseif (! $student->isRegisteredForActivity($found->activity)) {
                $previewError = "Anda tidak terdaftar pada data master kegiatan {$found->activity?->name}.";
            } elseif (! $found->isGlobal() && (int) $found->room_id !== (int) $student->room_id) {
                $previewError = "QR ini khusus untuk ruangan {$found->room?->code}. Ruangan Anda adalah {$student->room?->code}.";
            } else {
                $previewStudentMode = $this->resolveStudentMode($student, $found);

                if ($found->activity?->isPkkmb() && $found->session_number === 1 && $previewStudentMode === Room::MODE_OFFLINE) {
                    $previewError = 'Pada kegiatan PKKMB, Sesi 1 Offline dicatat oleh panitia/petugas di menu Registrasi (bukan lewat scan QR). Scan QR Offline berlaku untuk Sesi 2–4.';
                } else {
                    $previewQr = $found;
                }
            }
        }

        return view('qr.scan', [
            'title' => 'Scan QR Absen',
            'student' => $student,
            'activeActivity' => $activeActivity,
            'activeSessions' => $activeSessions,
            'activityAttendancesBySession' => $activityAttendancesBySession,
            'isPsdkuOnlineOnly' => $isPsdkuOnlineOnly,
            'rotationSchedule' => $rotationSchedule,
            'todayMode' => $todayMode,
            'shiftGroup' => $shiftGroup,
            'todayAttendances' => $todayAttendances,
            'previewQr' => $previewQr,
            'previewStudentMode' => $previewStudentMode,
            'previewError' => $previewError,
        ]);
    }

    /**
     * Proses check-in mahasiswa setelah scan QR token dari panitia.
     */
    public function checkin(Request $request): RedirectResponse
    {
        $user = $request->user();
        $student = $user->student()->with(['room.location', 'faculty', 'studyProgram'])->firstOrFail();

        $rawToken = (string) $request->input('token', '');
        $tokenValue = $this->extractToken($rawToken);

        if ($tokenValue === '') {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'QR Tidak Valid',
                'text' => 'Kode QR kosong atau tidak terbaca. Silakan pindai ulang QR dari panitia.',
                'icon' => 'error',
            ]);
        }

        $qrToken = AttendanceQrToken::with(['activity', 'room.location', 'session'])
            ->where('token', $tokenValue)
            ->first();

        if (! $qrToken) {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'QR Tidak Ditemukan',
                'text' => 'QR Absen tidak valid atau bukan berasal dari aplikasi ini.',
                'icon' => 'error',
            ]);
        }

        if ($qrToken->isRevoked()) {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'QR Ditutup',
                'text' => 'QR Absen ini telah ditutup oleh panitia.',
                'icon' => 'error',
            ]);
        }

        if ($qrToken->isExpired()) {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'QR Kedaluwarsa',
                'text' => "Batas waktu QR Absen ({$qrToken->duration_minutes} menit) telah berakhir. Silakan minta QR baru ke panitia.",
                'icon' => 'error',
            ]);
        }

        if ($qrToken->session && ! $qrToken->session->is_open) {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'Sesi Ditutup',
                'text' => "Sesi {$qrToken->session_number} ({$qrToken->session->name}) saat ini sedang ditutup.",
                'icon' => 'error',
            ]);
        }

        if (! $student->isRegisteredForActivity($qrToken->activity)) {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'Tidak Terdaftar di Kegiatan!',
                'text' => "Anda tidak terdaftar pada data master kegiatan {$qrToken->activity?->name}.",
                'icon' => 'error',
            ]);
        }

        if (! $qrToken->isGlobal() && (! $student->room_id || (int) $student->room_id !== (int) $qrToken->room_id)) {
            $qrRoom = $qrToken->room?->code ?? '-';
            $myRoom = $student->room?->code ?? 'belum ditetapkan';

            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'Ruangan Tidak Sesuai!',
                'text' => "QR ini khusus untuk ruangan {$qrRoom}, sedangkan Anda terdaftar di ruangan {$myRoom}.",
                'icon' => 'error',
            ]);
        }

        $effectiveMode = $this->resolveStudentMode($student, $qrToken);

        // Aturan PKKMB:
        // - Sesi 1 Offline -> dicatat oleh panitia/petugas di /registrasi (ditolak lewat scan QR)
        // - Sesi 1 Online (termasuk PSDKU) -> boleh scan QR berwaktu panitia
        // - Sesi 2-4 -> Offline dan Online boleh scan QR panitia bersamaan
        if ($qrToken->activity?->isPkkmb() && $qrToken->session_number === 1 && $effectiveMode === Room::MODE_OFFLINE) {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'Sesi 1 Offline Via Registrasi!',
                'text' => 'Pada kegiatan PKKMB, Sesi 1 Offline dicatat oleh panitia/petugas di menu Registrasi (scan ID Card / input NIM). Scan QR Offline berlaku untuk Sesi 2–4.',
                'icon' => 'warning',
            ]);
        }

        $alreadyAttended = Attendance::where('student_id', $student->id)
            ->where('activity_id', $qrToken->activity_id)
            ->whereDate('attendance_date', today())
            ->where('session_number', $qrToken->session_number)
            ->exists();

        if ($alreadyAttended) {
            return redirect()->route('qr-absen.scan')->with('swal', [
                'title' => 'Sudah Absen',
                'text' => "Anda sudah tercatat hadir pada Sesi {$qrToken->session_number} hari ini.",
                'icon' => 'info',
            ]);
        }

        // Validasi GPS hanya bila mode efektif mahasiswa adalah OFFLINE dan panitia mengaktifkan kewajiban GPS
        $capturedLat = is_numeric($request->input('latitude')) ? (float) $request->input('latitude') : null;
        $capturedLng = is_numeric($request->input('longitude')) ? (float) $request->input('longitude') : null;
        $distanceMeters = null;
        $targetLocation = $student->room?->location ?? $qrToken->room?->location;
        $mustCheckGps = $effectiveMode === Room::MODE_OFFLINE && $qrToken->require_gps;

        if ($effectiveMode === Room::MODE_OFFLINE && $targetLocation?->hasCoordinates()) {
            if ($mustCheckGps && ($capturedLat === null || $capturedLng === null)) {
                return redirect()->route('qr-absen.scan', ['token' => $qrToken->token])->with('swal', [
                    'title' => 'GPS Wajib Diaktifkan',
                    'text' => 'Sesi Offline ini mewajibkan tangkapan lokasi GPS perangkat Anda. Izinkan akses lokasi lalu coba lagi.',
                    'icon' => 'warning',
                ]);
            }

            if ($capturedLat !== null && $capturedLng !== null) {
                $distanceMeters = $targetLocation->distanceInMeters($capturedLat, $capturedLng);
                $maxRadius = $targetLocation->radius_meters ?? 200;

                if ($mustCheckGps && $distanceMeters !== null && $distanceMeters > $maxRadius) {
                    return redirect()->route('qr-absen.scan', ['token' => $qrToken->token])->with('swal', [
                        'title' => 'Di Luar Radius Lokasi!',
                        'text' => "Posisi GPS Anda berjarak {$distanceMeters}m dari {$targetLocation->name} (maksimal {$maxRadius}m).",
                        'icon' => 'error',
                    ]);
                }
            }
        }

        $roomLabel = $student->room?->code ?? $qrToken->room?->code ?? '-';

        Attendance::create([
            'student_id' => $student->id,
            'activity_id' => $qrToken->activity_id,
            'room_id' => $student->room_id,
            'location_id' => $student->room?->location_id ?? $targetLocation?->id,
            'latitude' => $capturedLat,
            'longitude' => $capturedLng,
            'distance_meters' => $distanceMeters,
            'attendance_session_id' => $qrToken->attendance_session_id,
            'session_number' => $qrToken->session_number,
            'attendance_date' => today(),
            'status' => Attendance::STATUS_HADIR,
            'registered_at' => now(),
            'recorded_by' => $qrToken->created_by,
            'notes' => 'Scan QR Absen (' . strtoupper($effectiveMode) . ") Sesi {$qrToken->session_number}" . ($qrToken->isGlobal() ? ' [Bersamaan]' : ''),
        ]);

        return redirect()->route('qr-absen.scan')->with('swal', [
            'title' => 'Absensi Berhasil!',
            'text' => "Kehadiran Anda pada Sesi {$qrToken->session_number} ({$roomLabel} - " . strtoupper($effectiveMode) . ') berhasil dicatat.',
            'icon' => 'success',
        ]);
    }

    /**
     * Tentukan mode efektif mahasiswa saat memindai QR:
     * - PSDKU Morowali / Tojo Una-Una pada PKKMB selalu ONLINE.
     * - Mahasiswa lain mengikuti mode rotasi ruangannya hari ini.
     */
    private function resolveStudentMode(Student $student, AttendanceQrToken $qrToken): string
    {
        if ($student->isPsdkuOnlineOnly($qrToken->activity)) {
            return Room::MODE_ONLINE;
        }

        if ($student->room) {
            return $student->room->modeToday($qrToken->activity, $student);
        }

        return $qrToken->mode === Room::MODE_ONLINE ? Room::MODE_ONLINE : Room::MODE_OFFLINE;
    }

    /**
     * Ekstrak token dari URL QR penuh maupun string token langsung.
     */
    private function extractToken(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (str_contains($trimmed, 'token=')) {
            $query = parse_url($trimmed, PHP_URL_QUERY);
            if ($query) {
                parse_str($query, $params);
                if (! empty($params['token']) && is_string($params['token'])) {
                    return trim($params['token']);
                }
            }
        }

        return $trimmed;
    }
}
