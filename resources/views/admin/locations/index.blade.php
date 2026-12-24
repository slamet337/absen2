@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .leaflet-map-overview { height: 320px; border-radius: 0.75rem; z-index: 1; }
        .leaflet-map-picker { height: 260px; border-radius: 0.5rem; z-index: 1; }
    </style>
@endpush

@section('content')
    <section class="section">
        <!-- Peta Sebaran Lokasi -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-0">Peta Sebaran Lokasi Kegiatan (Gugus 1, Gugus 2, dst)</h6>
                    <small class="text-muted">Klik pin pada peta untuk melihat detail lokasi dan radius presensi.</small>
                </div>
            </div>
            <div class="card-body pt-0">
                <div id="overviewMap" class="leaflet-map-overview"></div>
            </div>
        </div>

        <!-- Tabel Master Lokasi -->
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0">Master Lokasi Kegiatan</h6>
                    <small class="text-muted">Atur titik koordinat peta &amp; radius (meter) untuk setiap gugus/lokasi kegiatan.</small>
                </div>
                <button type="button" class="btn btn-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalAddLocation">
                    <i class="fa fa-plus me-1"></i> Tambah Lokasi
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="locationsTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama Lokasi</th>
                                <th>Kegiatan</th>
                                <th>Titik Peta &amp; Radius</th>
                                <th>Ruangan</th>
                                <th>Peserta</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($locations as $index => $loc)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="font-weight-bold">{{ $loc->code }}</td>
                                    <td>
                                        <div class="font-weight-bold text-primary">{{ $loc->name }}</div>
                                        <small class="text-muted">{{ $loc->description ?? '-' }}</small>
                                    </td>
                                    <td>{{ $loc->activity?->name ?? 'Semua Kegiatan' }}</td>
                                    <td>
                                        @if ($loc->hasCoordinates())
                                            <div class="text-xs">
                                                {{ number_format($loc->latitude, 5) }}, {{ number_format($loc->longitude, 5) }}
                                            </div>
                                            <span class="badge bg-gradient-info">Radius {{ $loc->radius_meters ?? 200 }}m</span>
                                            <a href="https://www.google.com/maps?q={{ $loc->latitude }},{{ $loc->longitude }}"
                                                target="_blank" class="text-xs text-primary ms-1">
                                                <i class="fa fa-map-marker-alt"></i> Maps
                                            </a>
                                        @else
                                            <span class="text-muted text-xs">Belum di-pin</span>
                                        @endif
                                    </td>
                                    <td>{{ $loc->rooms_count }}</td>
                                    <td>{{ $loc->students_count }}</td>
                                    <td>
                                        <button type="button" class="btn btn-outline-success btn-sm mb-0 btn-edit-location"
                                            data-bs-toggle="modal" data-bs-target="#modalEditLocation"
                                            data-action="{{ route('lokasi.update', $loc) }}"
                                            data-activity="{{ $loc->activity_id }}"
                                            data-code="{{ $loc->code }}"
                                            data-name="{{ $loc->name }}"
                                            data-description="{{ $loc->description }}"
                                            data-lat="{{ $loc->latitude }}"
                                            data-lng="{{ $loc->longitude }}"
                                            data-radius="{{ $loc->radius_meters ?? 200 }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <form action="{{ route('lokasi.destroy', $loc) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus lokasi {{ $loc->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm mb-0">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal Add Location -->
    <div class="modal fade" id="modalAddLocation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Lokasi Kegiatan &amp; Pin Peta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('lokasi.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Kegiatan</label>
                                <select class="form-select" name="activity_id">
                                    <option value="">-- Semua Kegiatan --</option>
                                    @foreach ($activities as $act)
                                        <option value="{{ $act->id }}" {{ $act->is_active ? 'selected' : '' }}>{{ $act->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Kode Lokasi</label>
                                <input type="text" class="form-control" name="code" placeholder="Contoh: G12" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nama Lokasi</label>
                                <input type="text" class="form-control" name="name" placeholder="Contoh: Gugus 12" required>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Keterangan / Area Gedung</label>
                                <input type="text" class="form-control" name="description" placeholder="Contoh: Gedung Auditorium Utama Lt. 1">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Latitude</label>
                                <input type="text" class="form-control" name="latitude" id="add_lat" value="-0.8364000">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Longitude</label>
                                <input type="text" class="form-control" name="longitude" id="add_lng" value="119.8937000">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Radius Validasi (meter)</label>
                                <input type="number" class="form-control" name="radius_meters" id="add_radius" value="200" min="10" max="50000">
                            </div>
                            <div class="col-12 mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted">Klik pada peta untuk memilih titik lokasi:</small>
                                    <button type="button" class="btn btn-outline-info btn-xs mb-0" onclick="detectMyLocation('add')">
                                        <i class="fa fa-crosshairs me-1"></i> Ambil GPS Saya
                                    </button>
                                </div>
                                <div id="addMapPicker" class="leaflet-map-picker"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Location -->
    <div class="modal fade" id="modalEditLocation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Lokasi Kegiatan &amp; Pin Peta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editLocationForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Kegiatan</label>
                                <select class="form-select" name="activity_id" id="ed_loc_activity">
                                    <option value="">-- Semua Kegiatan --</option>
                                    @foreach ($activities as $act)
                                        <option value="{{ $act->id }}">{{ $act->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Kode Lokasi</label>
                                <input type="text" class="form-control" name="code" id="ed_loc_code" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nama Lokasi</label>
                                <input type="text" class="form-control" name="name" id="ed_loc_name" required>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Keterangan / Area Gedung</label>
                                <input type="text" class="form-control" name="description" id="ed_loc_desc">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Latitude</label>
                                <input type="text" class="form-control" name="latitude" id="ed_lat">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Longitude</label>
                                <input type="text" class="form-control" name="longitude" id="ed_lng">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Radius Validasi (meter)</label>
                                <input type="number" class="form-control" name="radius_meters" id="ed_radius" value="200" min="10" max="50000">
                            </div>
                            <div class="col-12 mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted">Klik pada peta untuk memindahkan titik lokasi:</small>
                                    <button type="button" class="btn btn-outline-info btn-xs mb-0" onclick="detectMyLocation('ed')">
                                        <i class="fa fa-crosshairs me-1"></i> Ambil GPS Saya
                                    </button>
                                </div>
                                <div id="editMapPicker" class="leaflet-map-picker"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const DEFAULT_LAT = -0.8364;
        const DEFAULT_LNG = 119.8937;
        const allLocations = @json($locations->filter(fn ($l) => $l->hasCoordinates())->values());

        let addMap = null, addMarker = null, addCircle = null;
        let editMap = null, editMarker = null, editCircle = null;

        function setPickerPin(mode, lat, lng) {
            const radius = parseInt($('#' + mode + '_radius').val()) || 200;
            $('#' + mode + '_lat').val(Number(lat).toFixed(7));
            $('#' + mode + '_lng').val(Number(lng).toFixed(7));

            if (mode === 'add' && addMap) {
                addMarker.setLatLng([lat, lng]);
                addCircle.setLatLng([lat, lng]).setRadius(radius);
                addMap.setView([lat, lng], 16);
            } else if (mode === 'ed' && editMap) {
                editMarker.setLatLng([lat, lng]);
                editCircle.setLatLng([lat, lng]).setRadius(radius);
                editMap.setView([lat, lng], 16);
            }
        }

        function detectMyLocation(mode) {
            if (!navigator.geolocation) {
                Swal.fire('Tidak Didukung', 'Browser Anda tidak mendukung Geolocation GPS.', 'warning');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => setPickerPin(mode, pos.coords.latitude, pos.coords.longitude),
                (err) => Swal.fire('Gagal Ambil GPS', err.message, 'error'),
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        $(document).ready(function () {
            $('#locationsTable').DataTable();

            // 1. Peta Sebaran Semua Lokasi
            const overviewMap = L.map('overviewMap').setView([DEFAULT_LAT, DEFAULT_LNG], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(overviewMap);

            const bounds = [];
            allLocations.forEach((loc) => {
                const pos = [loc.latitude, loc.longitude];
                bounds.push(pos);
                L.marker(pos).addTo(overviewMap)
                    .bindPopup(`<strong>${loc.name} (${loc.code})</strong><br>${loc.description || ''}<br>Radius: ${loc.radius_meters || 200}m`);
                L.circle(pos, { radius: loc.radius_meters || 200, color: '#5e72e4', fillOpacity: 0.12 }).addTo(overviewMap);
            });
            if (bounds.length > 0) {
                overviewMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 17 });
            }

            // 2. Map Picker Modal Tambah
            $('#modalAddLocation').on('shown.bs.modal', function () {
                const lat = parseFloat($('#add_lat').val()) || DEFAULT_LAT;
                const lng = parseFloat($('#add_lng').val()) || DEFAULT_LNG;
                const rad = parseInt($('#add_radius').val()) || 200;

                if (!addMap) {
                    addMap = L.map('addMapPicker').setView([lat, lng], 16);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(addMap);
                    addMarker = L.marker([lat, lng]).addTo(addMap);
                    addCircle = L.circle([lat, lng], { radius: rad, color: '#2dce89', fillOpacity: 0.15 }).addTo(addMap);
                    addMap.on('click', (e) => setPickerPin('add', e.latlng.lat, e.latlng.lng));
                }
                setTimeout(() => addMap.invalidateSize(), 150);
            });

            $('#add_radius').on('input', function () {
                if (addCircle) addCircle.setRadius(parseInt($(this).val()) || 200);
            });

            // 3. Map Picker Modal Edit
            $('.btn-edit-location').on('click', function () {
                const btn = $(this);
                $('#editLocationForm').attr('action', btn.data('action'));
                $('#ed_loc_activity').val(btn.data('activity'));
                $('#ed_loc_code').val(btn.data('code'));
                $('#ed_loc_name').val(btn.data('name'));
                $('#ed_loc_desc').val(btn.data('description'));
                $('#ed_lat').val(btn.data('lat') || DEFAULT_LAT);
                $('#ed_lng').val(btn.data('lng') || DEFAULT_LNG);
                $('#ed_radius').val(btn.data('radius') || 200);
            });

            $('#modalEditLocation').on('shown.bs.modal', function () {
                const lat = parseFloat($('#ed_lat').val()) || DEFAULT_LAT;
                const lng = parseFloat($('#ed_lng').val()) || DEFAULT_LNG;
                const rad = parseInt($('#ed_radius').val()) || 200;

                if (!editMap) {
                    editMap = L.map('editMapPicker').setView([lat, lng], 16);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(editMap);
                    editMarker = L.marker([lat, lng]).addTo(editMap);
                    editCircle = L.circle([lat, lng], { radius: rad, color: '#5e72e4', fillOpacity: 0.15 }).addTo(editMap);
                    editMap.on('click', (e) => setPickerPin('ed', e.latlng.lat, e.latlng.lng));
                } else {
                    setPickerPin('ed', lat, lng);
                }
                setTimeout(() => editMap.invalidateSize(), 150);
            });

            $('#ed_radius').on('input', function () {
                if (editCircle) editCircle.setRadius(parseInt($(this).val()) || 200);
            });
        });
    </script>
@endpush
