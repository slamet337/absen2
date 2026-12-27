<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Room;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeActivity = Activity::active()->latest('id')->first();
        $totalStudents = Student::count();

        $registeredCount = $activeActivity
            ? Attendance::where('activity_id', $activeActivity->id)
                ->where('status', Attendance::STATUS_HADIR)
                ->distinct('student_id')
                ->count('student_id')
            : 0;

        if ($user->isAdmin()) {
            $rooms = Room::with('location')->withCount([
                'students',
                'attendances as registered_count' => function ($query) use ($activeActivity) {
                    if ($activeActivity) {
                        $query->where('activity_id', $activeActivity->id);
                    }
                },
            ])->orderBy('code')->get();

            return view('admin.dashboard', [
                'title' => 'Dashboard Admin',
                'mhs' => $totalStudents,
                'registed' => $registeredCount,
                'unregist' => max(0, $totalStudents - $registeredCount),
                'activeActivity' => $activeActivity,
                'rooms' => $rooms,
            ]);
        }

        if ($user->isPetugas()) {
            $room = $user->room;
            $roomStudentsCount = $room ? $room->students()->count() : 0;
            $roomRegisteredCount = ($room && $activeActivity)
                ? Attendance::where('activity_id', $activeActivity->id)
                    ->where('room_id', $room->id)
                    ->where('status', Attendance::STATUS_HADIR)
                    ->distinct('student_id')
                    ->count('student_id')
                : 0;

            return view('petugas.dashboard', [
                'title' => 'Dashboard Petugas',
                'mhs' => $totalStudents,
                'roomStudentsCount' => $roomStudentsCount,
                'registed' => $roomRegisteredCount,
                'room' => $room,
                'activeActivity' => $activeActivity,
            ]);
        }

        // Mahasiswa
        $student = $user->student()->with(['room.location', 'room.activity', 'faculty', 'studyProgram'])->first();
        $hasRegisteredToday = ($student && $activeActivity)
            ? Attendance::where('student_id', $student->id)
                ->where('activity_id', $activeActivity->id)
                ->whereDate('attendance_date', today())
                ->exists()
            : false;

        $isPsdkuOnlineOnly = $student ? $student->isPsdkuOnlineOnly($activeActivity) : false;
        $rotationSchedule = $student?->room ? $student->room->rotationSchedule($activeActivity, $student) : [];
        $todayMode = $student?->room ? $student->room->modeToday($activeActivity, $student) : null;
        $shiftGroup = $student?->room?->resolvedShiftGroup();

        $activeSessions = collect();
        $activityAttendancesBySession = collect();

        if ($student && $activeActivity) {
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

        $isRegisteredForActiveActivity = ($student && $activeActivity)
            ? $student->isRegisteredForActivity($activeActivity)
            : false;

        return view('mahasiswa.dashboard', [
            'title' => 'Dashboard Mahasiswa',
            'mhs' => $totalStudents,
            'student' => $student,
            'ruangan' => $student?->room?->code ?? 'Tidak Tersedia',
            'gugus' => $student?->room?->location?->name ?? $student?->room?->gugus ?? 'Tidak Tersedia',
            'hasRegisteredToday' => $hasRegisteredToday,
            'activeActivity' => $activeActivity,
            'isRegisteredForActiveActivity' => $isRegisteredForActiveActivity,
            'activeSessions' => $activeSessions,
            'activityAttendancesBySession' => $activityAttendancesBySession,
            'isPsdkuOnlineOnly' => $isPsdkuOnlineOnly,
            'rotationSchedule' => $rotationSchedule,
            'todayMode' => $todayMode,
            'shiftGroup' => $shiftGroup,
        ]);
    }
}
