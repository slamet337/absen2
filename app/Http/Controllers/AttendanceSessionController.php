<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AttendanceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceSessionController extends Controller
{
    public function index(Request $request): View
    {
        $activities = Activity::orderByDesc('is_active')->orderByDesc('id')->get();
        $selectedActivity = $request->filled('activity_id')
            ? Activity::find($request->integer('activity_id'))
            : (Activity::active()->latest('id')->first() ?? $activities->first());

        $sessions = $selectedActivity
            ? AttendanceSession::where('activity_id', $selectedActivity->id)
                ->withCount('attendances')
                ->orderBy('session_number')
                ->get()
            : collect();

        return view('admin.sessions.index', [
            'title' => 'Sesi Absen (Maks 4)',
            'activities' => $activities,
            'selectedActivity' => $selectedActivity,
            'sessions' => $sessions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'activity_id' => ['required', 'exists:activities,id'],
            'session_number' => ['required', 'integer', 'min:1', 'max:' . AttendanceSession::MAX_SESSIONS_LIMIT],
            'name' => ['required', 'string', 'max:100'],
            'session_date' => ['nullable', 'date'],
            'start_time' => ['nullable'],
            'end_time' => ['nullable'],
            'is_open' => ['nullable', 'boolean'],
        ]);

        $activity = Activity::findOrFail($validated['activity_id']);
        $maxAllowed = min((int) $activity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT);

        if ($validated['session_number'] > $maxAllowed) {
            return back()->with('swal', [
                'title' => 'Melebihi Batas Sesi!',
                'text' => "Kegiatan {$activity->name} hanya mengizinkan maksimal {$maxAllowed} sesi absen.",
                'icon' => 'error',
            ]);
        }

        $currentCount = AttendanceSession::where('activity_id', $activity->id)->count();
        if ($currentCount >= $maxAllowed) {
            return back()->with('swal', [
                'title' => 'Batas Tercapai!',
                'text' => "Jumlah sesi untuk kegiatan {$activity->name} sudah mencapai batas maksimal ({$maxAllowed} sesi).",
                'icon' => 'error',
            ]);
        }

        if (AttendanceSession::where('activity_id', $activity->id)->where('session_number', $validated['session_number'])->exists()) {
            return back()->with('swal', [
                'title' => 'Duplikat Sesi!',
                'text' => "Sesi ke-{$validated['session_number']} sudah ada pada kegiatan ini.",
                'icon' => 'error',
            ]);
        }

        AttendanceSession::create([
            'activity_id' => $activity->id,
            'session_number' => $validated['session_number'],
            'name' => $validated['name'],
            'session_date' => $validated['session_date'] ?? null,
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'is_open' => $request->boolean('is_open', true),
        ]);

        return redirect()->route('sesi-absen.index', ['activity_id' => $activity->id])->with('swal', [
            'title' => 'Berhasil!',
            'text' => "Sesi ke-{$validated['session_number']} berhasil ditambahkan.",
            'icon' => 'success',
        ]);
    }

    public function update(Request $request, AttendanceSession $attendanceSession): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'session_date' => ['nullable', 'date'],
            'start_time' => ['nullable'],
            'end_time' => ['nullable'],
            'is_open' => ['nullable', 'boolean'],
        ]);

        $attendanceSession->update([
            'name' => $validated['name'],
            'session_date' => $validated['session_date'] ?? null,
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'is_open' => $request->boolean('is_open'),
        ]);

        return redirect()->route('sesi-absen.index', ['activity_id' => $attendanceSession->activity_id])->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Sesi absen berhasil diperbarui.',
            'icon' => 'success',
        ]);
    }

    public function toggle(AttendanceSession $attendanceSession): RedirectResponse
    {
        $attendanceSession->update(['is_open' => ! $attendanceSession->is_open]);

        return redirect()->route('sesi-absen.index', ['activity_id' => $attendanceSession->activity_id])->with('swal', [
            'title' => 'Status Sesi Diperbarui',
            'text' => $attendanceSession->is_open
                ? "Sesi {$attendanceSession->session_number} ({$attendanceSession->name}) sekarang DIBUKA."
                : "Sesi {$attendanceSession->session_number} ({$attendanceSession->name}) sekarang DITUTUP.",
            'icon' => 'success',
        ]);
    }

    public function destroy(AttendanceSession $attendanceSession): RedirectResponse
    {
        $activityId = $attendanceSession->activity_id;
        $attendanceSession->delete();

        return redirect()->route('sesi-absen.index', ['activity_id' => $activityId])->with('swal', [
            'title' => 'Terhapus!',
            'text' => 'Sesi absen berhasil dihapus.',
            'icon' => 'success',
        ]);
    }
}
