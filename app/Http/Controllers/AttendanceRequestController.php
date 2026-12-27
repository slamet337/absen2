<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\AttendanceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceRequestController extends Controller
{
    public function index(Request $request): View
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

        $query = AttendanceRequest::with(['student.studyProgram', 'room', 'activity', 'session', 'reviewer'])
            ->latest('id');

        if ($activeActivity) {
            $query->where('activity_id', $activeActivity->id);
        }

        $usedQuota = 0;
        if ($user->isMahasiswa()) {
            $student = $user->student;
            $query->where('student_id', $student?->id ?? 0);

            if ($student && $activeActivity) {
                $usedQuota = AttendanceRequest::where('student_id', $student->id)
                    ->where('activity_id', $activeActivity->id)
                    ->whereIn('status', [AttendanceRequest::STATUS_PENDING, AttendanceRequest::STATUS_APPROVED])
                    ->count();
            }
        } elseif ($user->isPetugas()) {
            $query->where('room_id', $user->room_id ?? 0);
        }

        return view('requests.index', [
            'title' => 'Request Absen',
            'requests' => $query->get(),
            'activeActivity' => $activeActivity,
            'sessions' => $sessions,
            'maxSessions' => $maxSessions,
            'usedQuota' => $usedQuota,
            'maxQuota' => AttendanceRequest::MAX_REQUESTS_PER_ACTIVITY,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $student = $user->student()->firstOrFail();
        $activeActivity = Activity::active()->latest('id')->first();

        if (! $activeActivity) {
            return back()->with('swal', [
                'title' => 'Upss!',
                'text' => 'Belum ada kegiatan aktif saat ini.',
                'icon' => 'error',
            ]);
        }

        if (! $student->isRegisteredForActivity($activeActivity)) {
            return back()->with('swal', [
                'title' => 'Tidak Terdaftar di Kegiatan!',
                'text' => "Anda tidak terdaftar pada data master kegiatan {$activeActivity->name}.",
                'icon' => 'error',
            ]);
        }

        $maxSessions = min((int) $activeActivity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT);

        $validated = $request->validate([
            'request_date' => ['required', 'date'],
            'session_number' => ['required', 'integer', 'min:1', 'max:' . $maxSessions],
            'type' => ['required', Rule::in([
                AttendanceRequest::TYPE_SUSULAN,
                AttendanceRequest::TYPE_IZIN,
                AttendanceRequest::TYPE_SAKIT,
            ])],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ], [
            'session_number.max' => "Sesi absen maksimal sampai Sesi {$maxSessions}.",
            'reason.required' => 'Alasan pengajuan harus diisi.',
            'reason.min' => 'Alasan pengajuan minimal 5 karakter.',
            'attachment.mimes' => 'Lampiran harus berformat PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal 3MB.',
        ]);

        // Cek kuota maksimal 4 request (pending + approved) per kegiatan
        $usedQuota = AttendanceRequest::where('student_id', $student->id)
            ->where('activity_id', $activeActivity->id)
            ->whereIn('status', [AttendanceRequest::STATUS_PENDING, AttendanceRequest::STATUS_APPROVED])
            ->count();

        if ($usedQuota >= AttendanceRequest::MAX_REQUESTS_PER_ACTIVITY) {
            return redirect()->route('request-absen.index')->with('swal', [
                'title' => 'Kuota Habis!',
                'text' => 'Anda sudah mencapai batas maksimal ' . AttendanceRequest::MAX_REQUESTS_PER_ACTIVITY . ' kali request absen untuk kegiatan ini.',
                'icon' => 'error',
            ]);
        }

        // Cek apakah sudah hadir/tercatat pada tanggal & sesi tersebut
        $alreadyAttended = Attendance::where('student_id', $student->id)
            ->where('activity_id', $activeActivity->id)
            ->whereDate('attendance_date', $validated['request_date'])
            ->where('session_number', $validated['session_number'])
            ->exists();

        if ($alreadyAttended) {
            return redirect()->route('request-absen.index')->with('swal', [
                'title' => 'Sudah Tercatat!',
                'text' => "Absensi Anda untuk Sesi {$validated['session_number']} tanggal {$validated['request_date']} sudah tercatat.",
                'icon' => 'warning',
            ]);
        }

        // Cek duplikasi request aktif pada tanggal & sesi sama
        $duplicate = AttendanceRequest::where('student_id', $student->id)
            ->where('activity_id', $activeActivity->id)
            ->whereDate('request_date', $validated['request_date'])
            ->where('session_number', $validated['session_number'])
            ->whereIn('status', [AttendanceRequest::STATUS_PENDING, AttendanceRequest::STATUS_APPROVED])
            ->exists();

        if ($duplicate) {
            return redirect()->route('request-absen.index')->with('swal', [
                'title' => 'Duplikat Request!',
                'text' => "Anda sudah mengajukan request untuk Sesi {$validated['session_number']} tanggal {$validated['request_date']}.",
                'icon' => 'warning',
            ]);
        }

        $session = AttendanceSession::where('activity_id', $activeActivity->id)
            ->where('session_number', $validated['session_number'])
            ->first();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $ext = $request->file('attachment')->getClientOriginalExtension();
            $fileName = 'req_' . $student->nim . '_s' . $validated['session_number'] . '_' . time() . '.' . $ext;
            $attachmentPath = $request->file('attachment')->storeAs('uploads/requests', $fileName, 'public');
        }

        AttendanceRequest::create([
            'student_id' => $student->id,
            'activity_id' => $activeActivity->id,
            'attendance_session_id' => $session?->id,
            'room_id' => $student->room_id,
            'request_date' => $validated['request_date'],
            'session_number' => $validated['session_number'],
            'type' => $validated['type'],
            'reason' => trim($validated['reason']),
            'attachment_path' => $attachmentPath,
            'status' => AttendanceRequest::STATUS_PENDING,
        ]);

        return redirect()->route('request-absen.index')->with('swal', [
            'title' => 'Request Terkirim!',
            'text' => 'Pengajuan absen berhasil dikirim dan menunggu persetujuan Admin/Petugas.',
            'icon' => 'success',
        ]);
    }

    public function approve(Request $request, AttendanceRequest $attendanceRequest): RedirectResponse
    {
        $user = $request->user();

        if ($user->isPetugas() && $attendanceRequest->room_id !== $user->room_id) {
            return redirect()->route('blocked');
        }

        if ($attendanceRequest->status !== AttendanceRequest::STATUS_PENDING) {
            return redirect()->route('request-absen.index')->with('swal', [
                'title' => 'Info',
                'text' => 'Request ini sudah diproses sebelumnya.',
                'icon' => 'info',
            ]);
        }

        DB::transaction(function () use ($request, $user, $attendanceRequest) {
            $attendanceRequest->update([
                'status' => AttendanceRequest::STATUS_APPROVED,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_notes' => $request->input('review_notes', 'Disetujui'),
            ]);

            Attendance::updateOrCreate(
                [
                    'student_id' => $attendanceRequest->student_id,
                    'activity_id' => $attendanceRequest->activity_id,
                    'attendance_date' => $attendanceRequest->request_date->toDateString(),
                    'session_number' => $attendanceRequest->session_number,
                ],
                [
                    'room_id' => $attendanceRequest->room_id,
                    'location_id' => $attendanceRequest->room?->location_id,
                    'attendance_session_id' => $attendanceRequest->attendance_session_id,
                    'status' => $attendanceRequest->mappedAttendanceStatus(),
                    'registered_at' => now(),
                    'recorded_by' => $user->id,
                    'notes' => 'Disetujui dari request (' . strtoupper($attendanceRequest->type) . '): ' . $attendanceRequest->reason,
                ]
            );
        });

        return redirect()->route('request-absen.index')->with('swal', [
            'title' => 'Disetujui!',
            'text' => 'Request absen disetujui dan kehadiran otomatis tercatat.',
            'icon' => 'success',
        ]);
    }

    public function reject(Request $request, AttendanceRequest $attendanceRequest): RedirectResponse
    {
        $user = $request->user();

        if ($user->isPetugas() && $attendanceRequest->room_id !== $user->room_id) {
            return redirect()->route('blocked');
        }

        if ($attendanceRequest->status !== AttendanceRequest::STATUS_PENDING) {
            return redirect()->route('request-absen.index')->with('swal', [
                'title' => 'Info',
                'text' => 'Request ini sudah diproses sebelumnya.',
                'icon' => 'info',
            ]);
        }

        $attendanceRequest->update([
            'status' => AttendanceRequest::STATUS_REJECTED,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'review_notes' => $request->input('review_notes', 'Ditolak'),
        ]);

        return redirect()->route('request-absen.index')->with('swal', [
            'title' => 'Ditolak',
            'text' => 'Request absen telah ditolak.',
            'icon' => 'warning',
        ]);
    }

    public function destroy(Request $request, AttendanceRequest $attendanceRequest): RedirectResponse
    {
        $user = $request->user();

        if ($user->isMahasiswa()) {
            if ($attendanceRequest->student_id !== $user->student?->id || $attendanceRequest->status !== AttendanceRequest::STATUS_PENDING) {
                return redirect()->route('blocked');
            }
        } elseif (! $user->isAdmin()) {
            return redirect()->route('blocked');
        }

        if ($attendanceRequest->attachment_path) {
            Storage::disk('public')->delete($attendanceRequest->attachment_path);
        }

        $attendanceRequest->delete();

        return redirect()->route('request-absen.index')->with('swal', [
            'title' => 'Dibatalkan',
            'text' => 'Request absen berhasil dihapus.',
            'icon' => 'success',
        ]);
    }
}
