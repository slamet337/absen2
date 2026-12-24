@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #captureMap { height: 240px; border-radius: 0.75rem; z-index: 1; }
    </style>
@endpush

@section('content')
    <section class="section">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0">Registrasi / Presensi ({{ $activeActivity?->name ?? 'Belum ada kegiatan aktif' }})</h6>
                    @if (auth()->user()->isPetugas())
                        <small class="text-muted">
                            Ruangan Tugas Anda: <strong>{{ auth()->user()->room?->code ?? 'Belum ditetapkan' }}</strong>
                            @if ($roomShiftGroup)
                                <span class="badge bg-gradient-primary ms-1">Kode {{ $roomShiftGroup }}</span>
                            @endif
                            @if ($roomModeToday)
                                <span class="badge bg-gradient-{{ $roomModeToday === 'offline' ? 'warning' : 'info' }} ms-1">
                                    Hari Ini: {{ strtoupper($roomModeToday) }}
                                </span>
                            @endif
                            @if ($roomLocation)
                                &mdash; Lokasi: <strong>{{ $roomLocation->name }}</strong> (Radius {{ $roomLocation->radius_meters ?? 200 }}m)
                            @endif
                        </small>
                    @else
                        <small class="text-muted">Mode Administrator (dapat mengabsen peserta di semua ruangan)</small>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('qr-absen.manage') }}" class="btn btn-success btn-sm mb-0">
                        <i class="fa fa-qrcode me-1"></i> Buat QR Absen (Berwaktu)
                    </a>
                    <a href="{{ route('request-absen.index') }}" class="btn btn-outline-info btn-sm mb-0">
                        Request Absen
                    </a>
                    <a href="{{ route('mahasiswa.registered') }}" class="btn btn-outline-primary btn-sm mb-0">
                        Lihat Daftar Teregistrasi
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6 mb-3 mb-lg-0">
                        <form action="{{ route('registrasi.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="latitude" id="gps_lat">
                            <input type="hidden" name="longitude" id="gps_lng">

                            <div class="mb-3">
                                <label for="session_number" class="form-label">Pilih Sesi Absen (Maks {{ $activeActivity?->max_sessions ?? 4 }} Sesi)</label>
                                <select class="form-select" name="session_number" id="session_number" required>
                                    @if ($sessions->isNotEmpty())
                                        @foreach ($sessions as $sess)
                                            <option value="{{ $sess->session_number }}" {{ ! $sess->is_open && ! auth()->user()->isAdmin() ? 'disabled' : '' }}>
                                                Sesi {{ $sess->session_number }} - {{ $sess->name }}
                                                {{ $sess->is_open ? '(Dibuka)' : '(Ditutup)' }}
                                            </option>
                                        @endforeach
                                    @else
                                        @for ($i = 1; $i <= min($activeActivity?->max_sessions ?? 4, 4); $i++)
                                            <option value="{{ $i }}">Sesi {{ $i }}</option>
                                        @endfor
                                    @endif
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="nim" class="form-label">Scan QR / Masukkan NIM Peserta</label>
                                <input type="text" class="form-control form-control-lg" name="nim" id="nim"
                                    placeholder="Contoh: A1112510001" autofocus required>
                            </div>

                            @if (auth()->user()->isAdmin())
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="bypass_schedule" name="bypass_schedule" value="1">
                                    <label class="form-check-label" for="bypass_schedule">
                                        Izinkan registrasi di luar jadwal / sesi tertutup (khusus Admin)
                                    </label>
                                </div>
                            @endif

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <button type="submit" class="btn btn-primary mb-0">
                                    <i class="fa fa-check-circle me-1"></i> Proses Registrasi
                                </button>
                                <button type="button" class="btn btn-outline-info mb-0" onclick="captureGps()">
                                    <i class="fa fa-crosshairs me-1"></i> Tangkap Ulang GPS
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="col-lg-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-xs font-weight-bold text-uppercase">Tangkapan Peta &amp; Koordinat GPS</span>
                            <span id="gpsStatusBadge" class="badge bg-gradient-secondary">Mendeteksi GPS...</span>
                        </div>
                        <div id="captureMap"></div>
                        <small id="gpsCoordText" class="text-muted d-block mt-1">Menunggu koordinat GPS perangkat...</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Registrasi Hari Ini ({{ now()->format('d-m-Y') }})</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="todayTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama</th>
                                <th>Lokasi</th>
                                <th>Ruangan</th>
                                <th>Sesi</th>
                                <th>Tangkapan Peta</th>
                                <th>Waktu</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayAttendances as $index => $att)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="font-weight-bold">{{ $att->student?->nim }}</td>
                                    <td>{{ $att->student?->name }}</td>
                                    <td>{{ $att->location?->name ?? $att->room?->location?->name ?? $att->room?->gugus ?? '-' }}</td>
                                    <td>{{ $att->room?->code ?? '-' }}</td>
                                    <td><span class="badge bg-gradient-info">Sesi {{ $att->session_number }}</span></td>
                                    <td>
                                        @if ($att->latitude && $att->longitude)
                                            <a href="https://www.google.com/maps?q={{ $att->latitude }},{{ $att->longitude }}"
                                                target="_blank" class="badge bg-gradient-primary">
                                                <i class="fa fa-map-marker-alt me-1"></i>
                                                Peta {{ $att->distance_meters !== null ? '(' . $att->distance_meters . 'm)' : '' }}
                                            </a>
                                        @else
                                            <span class="text-muted text-xs">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $att->registered_at?->format('H:i:s') }}</td>
                                    <td>
                                        <span class="badge bg-gradient-{{ $att->status === 'hadir' ? 'success' : ($att->status === 'izin' ? 'info' : 'warning') }}">
                                            {{ strtoupper($att->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const targetLoc = @json($roomLocation);
        const initLat = targetLoc?.latitude ?? -0.8364;
        const initLng = targetLoc?.longitude ?? 119.8937;
        let captureMap = null;
        let userMarker = null;

        function haversineMeters(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) ** 2 +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
            return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
        }

        function updateCapturedPin(lat, lng, sourceLabel = 'GPS') {
            $('#gps_lat').val(lat.toFixed(7));
            $('#gps_lng').val(lng.toFixed(7));

            if (userMarker) {
                userMarker.setLatLng([lat, lng]);
            } else {
                userMarker = L.marker([lat, lng]).addTo(captureMap).bindPopup('Posisi Tangkapan (' + sourceLabel + ')');
            }
            captureMap.setView([lat, lng], 16);

            let text = `${sourceLabel}: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            if (targetLoc?.latitude && targetLoc?.longitude) {
                const dist = haversineMeters(lat, lng, targetLoc.latitude, targetLoc.longitude);
                const maxRad = targetLoc.radius_meters || 200;
                const inside = dist <= maxRad;
                text += ` | Jarak ke ${targetLoc.name}: ${dist}m (maks ${maxRad}m)`;
                $('#gpsStatusBadge')
                    .removeClass('bg-gradient-secondary bg-gradient-danger bg-gradient-success')
                    .addClass(inside ? 'bg-gradient-success' : 'bg-gradient-danger')
                    .text(inside ? `Dalam Radius (${dist}m)` : `Di Luar Radius (${dist}m)`);
            } else {
                $('#gpsStatusBadge')
                    .removeClass('bg-gradient-secondary bg-gradient-danger')
                    .addClass('bg-gradient-success')
                    .text('GPS Tertangkap');
            }
            $('#gpsCoordText').text(text);
        }

        function captureGps() {
            if (!navigator.geolocation) {
                $('#gpsStatusBadge').text('GPS Tidak Didukung');
                $('#gpsCoordText').text('Browser tidak mendukung GPS. Anda dapat klik peta untuk memilih titik manual.');
                return;
            }
            $('#gpsStatusBadge').text('Mendeteksi GPS...');
            navigator.geolocation.getCurrentPosition(
                (pos) => updateCapturedPin(pos.coords.latitude, pos.coords.longitude, 'GPS'),
                (err) => {
                    $('#gpsStatusBadge').removeClass('bg-gradient-success').addClass('bg-gradient-warning').text('GPS Tidak Aktif');
                    $('#gpsCoordText').text('Gagal menangkap GPS (' + err.message + '). Izinkan akses lokasi atau klik pada peta.');
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        $(document).ready(function () {
            $('#todayTable').DataTable();

            captureMap = L.map('captureMap').setView([initLat, initLng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap'
            }).addTo(captureMap);

            if (targetLoc?.latitude && targetLoc?.longitude) {
                L.circle([targetLoc.latitude, targetLoc.longitude], {
                    radius: targetLoc.radius_meters || 200,
                    color: '#2dce89',
                    fillOpacity: 0.15
                }).addTo(captureMap).bindPopup(`Area ${targetLoc.name} (Radius ${targetLoc.radius_meters || 200}m)`);
            }

            captureMap.on('click', function (e) {
                updateCapturedPin(e.latlng.lat, e.latlng.lng, 'Pin Peta');
            });

            captureGps();
        });
    </script>
@endpush
