<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AttendanceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(): View
    {
        return view('admin.activities.index', [
            'title' => 'Kegiatan',
            'activities' => Activity::withCount(['rooms', 'locations', 'attendances', 'sessions'])->latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'max_sessions' => ['required', 'integer', 'min:1', 'max:' . Activity::MAX_SESSIONS_LIMIT],
            'requires_statement_pdf' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'max_sessions.max' => 'Maksimal jumlah sesi absen adalah 4 sesi.',
            'max_sessions.min' => 'Minimal jumlah sesi absen adalah 1 sesi.',
        ]);

        $slug = Str::slug($validated['name']);
        if (Activity::where('slug', $slug)->exists()) {
            $slug .= '-' . time();
        }

        $isActive = $request->boolean('is_active');
        if ($isActive) {
            Activity::where('is_active', true)->update(['is_active' => false]);
        }

        $activity = Activity::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'location' => $validated['location'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'max_sessions' => $validated['max_sessions'],
            'requires_statement_pdf' => $request->boolean('requires_statement_pdf'),
            'is_active' => $isActive,
        ]);

        for ($i = 1; $i <= $activity->max_sessions; $i++) {
            AttendanceSession::create([
                'activity_id' => $activity->id,
                'session_number' => $i,
                'name' => "Sesi {$i}",
                'session_date' => $activity->start_date ?? now()->toDateString(),
                'is_open' => true,
            ]);
        }

        return redirect()->route('kegiatan.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => "Kegiatan berhasil ditambahkan dengan {$activity->max_sessions} sesi absen.",
            'icon' => 'success',
        ]);
    }

    public function update(Request $request, Activity $activity): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'max_sessions' => ['required', 'integer', 'min:1', 'max:' . Activity::MAX_SESSIONS_LIMIT],
            'requires_statement_pdf' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'max_sessions.max' => 'Maksimal jumlah sesi absen adalah 4 sesi.',
        ]);

        $isActive = $request->boolean('is_active');
        if ($isActive) {
            Activity::where('id', '!=', $activity->id)->update(['is_active' => false]);
        }

        $activity->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'location' => $validated['location'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'max_sessions' => $validated['max_sessions'],
            'requires_statement_pdf' => $request->boolean('requires_statement_pdf'),
            'is_active' => $isActive,
        ]);

        // Pastikan sesi 1..max_sessions otomatis tersedia jika jumlah sesi ditambah oleh Admin
        for ($i = 1; $i <= $activity->max_sessions; $i++) {
            AttendanceSession::firstOrCreate(
                [
                    'activity_id' => $activity->id,
                    'session_number' => $i,
                ],
                [
                    'name' => "Sesi {$i}",
                    'session_date' => $activity->start_date ?? now()->toDateString(),
                    'is_open' => true,
                ]
            );
        }

        return redirect()->route('kegiatan.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Kegiatan berhasil diperbarui.',
            'icon' => 'success',
        ]);
    }

    public function destroy(Activity $activity): RedirectResponse
    {
        $activity->delete();

        return redirect()->route('kegiatan.index')->with('swal', [
            'title' => 'Terhapus!',
            'text' => 'Kegiatan berhasil dihapus.',
            'icon' => 'success',
        ]);
    }
}
