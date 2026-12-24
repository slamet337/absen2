<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Location;
use App\Models\Room;
use App\Services\RoomAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private readonly RoomAssignmentService $roomAssignment) {}
    public function index(): View
    {
        $activeActivity = Activity::active()->latest('id')->first();

        return view('admin.rooms.index', [
            'title' => 'Ruangan & Kelas',
            'rooms' => Room::with(['activity', 'location'])->withCount('students')->orderBy('code')->get(),
            'activities' => Activity::orderByDesc('is_active')->orderBy('name')->get(),
            'locations' => Location::orderBy('code')->get(),
            'activeActivity' => $activeActivity,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'activity_id' => ['nullable', 'exists:activities,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'code' => ['required', 'string', 'max:30', 'unique:rooms,code'],
            'name' => ['required', 'string', 'max:100'],
            'gugus' => ['nullable', 'string', 'max:50'],
            'shift_group' => ['nullable', Rule::in(['A', 'B'])],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'type' => ['required', Rule::in(['online', 'offline'])],
            'meeting_link' => ['nullable', 'url', 'max:255'],
            'schedule_date' => ['nullable', 'date'],
            'attendance_start_time' => ['nullable'],
            'attendance_end_time' => ['nullable'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        if (empty($validated['shift_group'])) {
            $last = substr($validated['code'], -1);
            $validated['shift_group'] = in_array($last, ['A', 'B'], true) ? $last : null;
        }

        if (! empty($validated['location_id'])) {
            $location = Location::find($validated['location_id']);
            if ($location) {
                $validated['gugus'] = $location->name;
            }
        }

        Room::create($validated);

        return redirect()->route('ruangan.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Ruangan / Kelas berhasil ditambahkan.',
            'icon' => 'success',
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'activity_id' => ['nullable', 'exists:activities,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($room->id)],
            'name' => ['required', 'string', 'max:100'],
            'gugus' => ['nullable', 'string', 'max:50'],
            'shift_group' => ['nullable', Rule::in(['A', 'B'])],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'type' => ['required', Rule::in(['online', 'offline'])],
            'meeting_link' => ['nullable', 'url', 'max:255'],
            'schedule_date' => ['nullable', 'date'],
            'attendance_start_time' => ['nullable'],
            'attendance_end_time' => ['nullable'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        if (empty($validated['shift_group'])) {
            $last = substr($validated['code'], -1);
            $validated['shift_group'] = in_array($last, ['A', 'B'], true) ? $last : null;
        }

        if (! empty($validated['location_id'])) {
            $location = Location::find($validated['location_id']);
            if ($location) {
                $validated['gugus'] = $location->name;
            }
        }

        $room->update($validated);

        return redirect()->route('ruangan.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Ruangan / Kelas berhasil diperbarui.',
            'icon' => 'success',
        ]);
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        return redirect()->route('ruangan.index')->with('swal', [
            'title' => 'Terhapus!',
            'text' => 'Ruangan / Kelas berhasil dihapus.',
            'icon' => 'success',
        ]);
    }

    /**
     * Distribusikan ulang seluruh mahasiswa berdasarkan digit terakhir NIM dan kuota tiap ruangan.
     */
    public function redistribute(): RedirectResponse
    {
        $stats = $this->roomAssignment->redistributeAll();

        $msg = "Berhasil menempatkan {$stats['assigned']} mahasiswa";
        if ($stats['overflowed'] > 0) {
            $msg .= " ({$stats['overflowed']} dialihkan otomatis karena gugus tujuan penuh)";
        }
        if ($stats['unassigned'] > 0) {
            $msg .= ". {$stats['unassigned']} mahasiswa belum mendapat ruangan karena seluruh kuota penuh.";
        } else {
            $msg .= '.';
        }

        return redirect()->route('ruangan.index')->with('swal', [
            'title' => 'Distribusi Selesai!',
            'text' => $msg,
            'icon' => $stats['unassigned'] > 0 ? 'warning' : 'success',
        ]);
    }
}
