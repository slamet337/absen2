<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Room;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && ! $user->isPetugas()) {
            return redirect()->route('blocked');
        }

        $activeActivity = Activity::active()->latest('id')->first();

        $sessions = $activeActivity
            ? AttendanceSession::where('activity_id', $activeActivity->id)
                ->where('session_number', '<=', min((int) $activeActivity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT))
                ->orderBy('session_number')
                ->get()
            : collect();

        $todayAttendances = collect();
        if ($activeActivity) {
            $query = Attendance::with(['student.studyProgram', 'room.location', 'location', 'session'])
                ->where('activity_id', $activeActivity->id)
                ->whereDate('attendance_date', today())
                ->latest('registered_at');

            if ($user->isPetugas()) {
                $query->where('room_id', $user->room_id ?? 0);
            }

            $todayAttendances = $query->limit(100)->get();
        }

        $room = $user->isPetugas() ? $user->room()->with('location')->first() : null;
        $roomLocation = $room?->location;
        $roomModeToday = $room ? $room->modeToday($activeActivity) : null;

        return view('registrasi.index', [
            'title' => 'Registrasi',
            'activeActivity' => $activeActivity,
            'sessions' => $sessions,
            'todayAttendances' => $todayAttendances,
            'roomLocation' => $roomLocation,
            'roomModeToday' => $roomModeToday,
            'roomShiftGroup' => $room?->resolvedShiftGroup(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Mahasiswa tidak diperbolehkan absen mandiri; wajib melalui Admin atau Petugas ruangan terkait
        if (! $user->isAdmin() && ! $user->isPetugas()) {
            return redirect()->route('blocked');
        }

        $nim = strtoupper(trim((string) $request->input('nim')));

        if ($nim === '') {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Upss!',
                'text' => 'NIM kosong, silakan masukkan atau scan NIM terlebih dahulu.',
                'icon' => 'error',
            ]);
        }

        $activeActivity = Activity::active()->latest('id')->first();
        if (! $activeActivity) {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Upss!',
                'text' => 'Belum ada kegiatan yang aktif saat ini.',
                'icon' => 'error',
            ]);
        }

        $maxSessions = min((int) $activeActivity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT);
        $sessionNumber = (int) $request->input('session_number', 1);

        if ($sessionNumber < 1 || $sessionNumber > $maxSessions) {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Sesi Tidak Valid!',
                'text' => "Sesi absen harus antara 1 sampai {$maxSessions}.",
                'icon' => 'error',
            ]);
        }

        $session = AttendanceSession::where('activity_id', $activeActivity->id)
            ->where('session_number', $sessionNumber)
            ->first();

        if ($session && ! $session->is_open && ! ($user->isAdmin() && $request->boolean('bypass_schedule'))) {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Sesi Ditutup!',
                'text' => "Sesi {$sessionNumber} ({$session->name}) saat ini sedang ditutup.",
                'icon' => 'error',
            ]);
        }

        $student = Student::with(['room.location', 'faculty', 'studyProgram'])->where('nim', $nim)->first();
        if (! $student) {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Upss!',
                'text' => "NIM {$nim} tidak ditemukan.",
                'icon' => 'error',
            ]);
        }

        // Pastikan mahasiswa terdaftar pada data master kegiatan aktif
        if (! $student->isRegisteredForActivity($activeActivity)) {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Tidak Terdaftar di Kegiatan!',
                'text' => "Peserta {$nim} tidak terdaftar pada data master kegiatan {$activeActivity->name}.",
                'icon' => 'error',
            ]);
        }

        // Petugas hanya bisa mengabsen peserta yang terdaftar di ruangannya
        if ($user->isPetugas()) {
            if (! $user->room_id || $student->room_id !== $user->room_id) {
                $roomCode = $user->room?->code ?? 'belum ditetapkan';

                return redirect()->route('registrasi.index')->with('swal', [
                    'title' => 'Akses Ditolak!',
                    'text' => "Peserta {$nim} tidak terdaftar di ruangan tugas Anda ({$roomCode}).",
                    'icon' => 'error',
                ]);
            }
        }

        // Validasi koordinat GPS & radius lokasi hanya untuk mode OFFLINE
        $capturedLat = is_numeric($request->input('latitude')) ? (float) $request->input('latitude') : null;
        $capturedLng = is_numeric($request->input('longitude')) ? (float) $request->input('longitude') : null;
        $distanceMeters = null;
        $targetLocation = $student->room?->location;
        $roomModeToday = $student->room ? $student->room->modeToday($activeActivity, $student) : Room::MODE_OFFLINE;

        if ($roomModeToday === Room::MODE_OFFLINE && $capturedLat !== null && $capturedLng !== null && $targetLocation?->hasCoordinates()) {
            $distanceMeters = $targetLocation->distanceInMeters($capturedLat, $capturedLng);
            $maxRadius = $targetLocation->radius_meters ?? 200;

            if ($user->isPetugas() && $distanceMeters !== null && $distanceMeters > $maxRadius) {
                return redirect()->route('registrasi.index')->with('swal', [
                    'title' => 'Di Luar Radius Lokasi!',
                    'text' => "Tangkapan GPS Anda berjarak {$distanceMeters} meter dari {$targetLocation->name} (maksimal {$maxRadius} meter).",
                    'icon' => 'error',
                ]);
            }
        }

        // Validasi jadwal hari ini (kecuali admin memilih bypass)
        $scheduleDate = $student->effectiveScheduleDate();
        if ($scheduleDate && ! $scheduleDate->isToday() && ! ($user->isAdmin() && $request->boolean('bypass_schedule'))) {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Upss!',
                'text' => "NIM {$nim} tidak dijadwalkan registrasi hari ini (Jadwal: {$scheduleDate->format('d-m-Y')}).",
                'icon' => 'error',
            ]);
        }

        // Cek apakah sudah registrasi pada sesi ini hari ini
        $alreadyRegistered = Attendance::where('student_id', $student->id)
            ->where('activity_id', $activeActivity->id)
            ->whereDate('attendance_date', today())
            ->where('session_number', $sessionNumber)
            ->exists();

        if ($alreadyRegistered) {
            return redirect()->route('registrasi.index')->with('swal', [
                'title' => 'Upss!',
                'text' => "NIM {$nim} sudah melakukan registrasi Sesi {$sessionNumber} hari ini.",
                'icon' => 'error',
            ]);
        }

        Attendance::create([
            'student_id' => $student->id,
            'activity_id' => $activeActivity->id,
            'room_id' => $student->room_id,
            'location_id' => $student->room?->location_id,
            'latitude' => $capturedLat,
            'longitude' => $capturedLng,
            'distance_meters' => $distanceMeters,
            'attendance_session_id' => $session?->id,
            'session_number' => $sessionNumber,
            'attendance_date' => today(),
            'status' => Attendance::STATUS_HADIR,
            'registered_at' => now(),
            'recorded_by' => $user->id,
            'notes' => "Dicatat oleh {$user->name} (Sesi {$sessionNumber})",
        ]);

        return redirect()->route('registrasi.index')->with('swal', [
            'title' => 'Good Job!',
            'text' => "NIM {$nim} ({$student->name}) berhasil registrasi Sesi {$sessionNumber}.",
            'icon' => 'success',
        ]);
    }
}
