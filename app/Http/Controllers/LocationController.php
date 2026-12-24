<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        return view('admin.locations.index', [
            'title' => 'Lokasi Kegiatan',
            'locations' => Location::with('activity')
                ->withCount(['rooms', 'students', 'attendances'])
                ->orderBy('code')
                ->get(),
            'activities' => Activity::orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'activity_id' => ['nullable', 'exists:activities,id'],
            'code' => ['required', 'string', 'max:30', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['nullable', 'integer', 'min:10', 'max:50000'],
        ], [
            'code.required' => 'Kode lokasi harus diisi (mis. G1, G2).',
            'code.unique' => 'Kode lokasi sudah digunakan.',
            'name.required' => 'Nama lokasi harus diisi (mis. Gugus 1).',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['radius_meters'] = $validated['radius_meters'] ?? 200;

        Location::create($validated);

        return redirect()->route('lokasi.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Lokasi kegiatan beserta titik peta berhasil ditambahkan.',
            'icon' => 'success',
        ]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'activity_id' => ['nullable', 'exists:activities,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('locations', 'code')->ignore($location->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['nullable', 'integer', 'min:10', 'max:50000'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['radius_meters'] = $validated['radius_meters'] ?? 200;

        $location->update($validated);
        // Sinkronkan label gugus di ruangan yang terhubung ke lokasi ini
        $location->rooms()->update(['gugus' => $location->name]);

        return redirect()->route('lokasi.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Lokasi kegiatan beserta titik peta berhasil diperbarui.',
            'icon' => 'success',
        ]);
    }

    public function destroy(Location $location): RedirectResponse
    {
        $location->delete();

        return redirect()->route('lokasi.index')->with('swal', [
            'title' => 'Terhapus!',
            'text' => 'Lokasi kegiatan berhasil dihapus.',
            'icon' => 'success',
        ]);
    }
}
