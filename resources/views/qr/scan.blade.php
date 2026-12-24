@extends('layouts.app')

@section('content')
    <section class="section">
        <!-- Info Jadwal Rotasi Kode A / B -->
        <div class="card mb-4">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h6 class="mb-0">
                            Scan QR Absen &mdash; Ruangan <strong>{{ $student->room?->code ?? 'Belum Diatur' }}</strong>
                            @if ($isPsdkuOnlineOnly)
                                <span class="badge bg-gradient-info ms-1">Khusus Online (PSDKU)</span>
                            @elseif ($shiftGroup)
                                <span class="badge bg-gradient-primary ms-1">Kode {{ $shiftGroup }}</span>
                            @endif
                        </h6>
                        <small class="text-muted">
                            Kegiatan Aktif: <strong>{{ $activeActivity?->name ?? '-' }}</strong>
                            ({{ $activeActivity ? min((int) $activeActivity->max_sessions, 4) : 0 }} Sesi) &bull;
                            Lokasi/Gugus: <strong>{{ $student->room?->location?->name ?? $student->room?->gugus ?? '-' }}</strong>
                        </small>
                    </div>
                    @if ($todayMode)
                        <span class="badge bg-gradient-{{ $todayMode === 'offline' ? 'warning' : 'info' }} px-3 py-2">
                            Hari Ini: {{ strtoupper($todayMode) }} {{ $todayMode === 'online' ? '(Zoom / Meet)' : '(Tatap Muka)' }}
                        </span>
                    @endif
                </div>

                @if (! empty($rotationSchedule))
                    @php
                        $rotCol = match (count($rotationSchedule)) {
                            1 => 'col-12',
                            2 => 'col-md-6',
                            3 => 'col-md-4',
                            default => 'col-md-6 col-xl-3',
                        };
                    @endphp
                    <div class="row g-2 mt-1">
                        @foreach ($rotationSchedule as $day)
                            <div class="{{ $rotCol }}">
                                <div class="border rounded p-2 d-flex justify-content-between align-items-center {{ $day['is_today'] ? 'border-primary bg-light' : '' }}">
                                    <div class="text-xs">
                                        <strong>Hari ke-{{ $day['day'] }}</strong> ({{ $day['date']->format('d M Y') }})
                                        @if ($day['is_today'])
                                            <span class="badge bg-gradient-dark ms-1">Hari Ini</span>
                                        @endif
                                    </div>
                                    <span class="badge bg-gradient-{{ $day['mode'] === 'offline' ? 'warning' : 'info' }}">
                                        {{ strtoupper($day['mode']) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="row">
            <!-- Panel Kamera Scanner / Konfirmasi Token -->
            <div class="col-lg-7 mb-4">
                <div class="card h-100">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="fa fa-camera me-1 text-primary"></i> Pindai QR Absen</h6>
                        <span id="gpsScanBadge" class="badge bg-gradient-secondary">GPS: Memeriksa...</span>
                    </div>
                    <div class="card-body">
                        @if ($previewError)
                            <div class="alert alert-danger text-white">
                                <strong>Tidak Dapat Diproses!</strong><br>{{ $previewError }}
                            </div>
                        @endif

                        @if ($previewQr)
                            @php
                                $effectivePreviewMode = $previewStudentMode ?? $previewQr->mode;
                            @endphp
                            <div class="border border-success rounded p-3 mb-3 bg-light">
                                <h6 class="text-success mb-1"><i class="fa fa-check-circle me-1"></i> QR Absen Terdeteksi!</h6>
                                <div class="text-sm mb-2">
                                    Kegiatan: <strong>{{ $previewQr->activity?->name }}</strong><br>
                                    Cakupan: <strong>{{ $previewQr->isGlobal() ? 'Semua Ruangan (Bersamaan)' : 'Ruangan ' . $previewQr->room?->code }}</strong> &bull;
                                    Sesi: <strong>Sesi {{ $previewQr->session_number }}</strong><br>
                                    Mode Anda: <span class="badge bg-gradient-{{ $effectivePreviewMode === 'offline' ? 'warning' : 'info' }}">{{ strtoupper($effectivePreviewMode) }}</span>
                                    @if ($previewQr->isGlobal())
                                        <small class="text-muted ms-1">(Ruangan Anda: {{ $student->room?->code ?? '-' }})</small>
                                    @endif
                                    <br>
                                    Sisa waktu QR: <strong>{{ gmdate('i:s', $previewQr->remainingSeconds()) }}</strong> (berakhir {{ $previewQr->expires_at->format('H:i:s') }})
                                </div>
                                @if ($previewQr->require_gps && $effectivePreviewMode === 'offline')
                                    <div class="text-xs text-muted mb-2">
                                        <i class="fa fa-map-marker-alt text-danger me-1"></i>
                                        Absensi Offline ini mewajibkan GPS aktif dalam radius lokasi gugus Anda.
                                    </div>
                                @endif
                                <form action="{{ route('qr-absen.checkin') }}" method="POST" id="confirmCheckinForm">
                                    @csrf
                                    <input type="hidden" name="token" value="{{ $previewQr->token }}">
                                    <input type="hidden" name="latitude" class="scan-lat">
                                    <input type="hidden" name="longitude" class="scan-lng">
                                    <button type="submit" class="btn btn-success mb-0">
                                        <i class="fa fa-check me-1"></i> Konfirmasi Kehadiran Sekarang
                                    </button>
                                    <a href="{{ route('qr-absen.scan') }}" class="btn btn-outline-secondary mb-0 ms-1">Batal</a>
                                </form>
                            </div>
                        @endif

                        <div id="qr-reader" style="width: 100%; max-width: 460px; margin: 0 auto;"></div>
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-primary btn-sm" id="btnStartScan" onclick="startCameraScanner()">
                                <i class="fa fa-camera me-1"></i> Mulai Kamera Scan QR
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnStopScan" onclick="stopCameraScanner()">
                                <i class="fa fa-stop me-1"></i> Hentikan Kamera
                            </button>
                            <button type="button" class="btn btn-outline-info btn-sm ms-1" onclick="captureStudentGps()">
                                <i class="fa fa-crosshairs me-1"></i> Refresh GPS
                            </button>
                        </div>
                        <p class="text-xs text-muted text-center mt-2 mb-0">
                            Arahkan kamera ke QR Code yang ditampilkan oleh panitia/petugas ruangan (di proyektor atau share screen Zoom/Meet).
                            Absensi hanya sah jika QR masih dalam batas waktu menit panitia.
                        </p>

                        <form action="{{ route('qr-absen.checkin') }}" method="POST" id="autoScannerForm" class="d-none">
                            @csrf
                            <input type="hidden" name="token" id="scanned_token">
                            <input type="hidden" name="latitude" class="scan-lat">
                            <input type="hidden" name="longitude" class="scan-lng">
                        </form>
                    </div>
                </div>
            </div>

            <!-- Panel Sesi Kegiatan Aktif (Mengikuti Pengaturan Admin) -->
            <div class="col-lg-5 mb-4">
                <div class="card h-100">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Sesi Kegiatan Aktif</h6>
                            <small class="text-muted">
                                {{ $activeActivity?->name ?? 'Belum ada kegiatan' }}
                                ({{ $activeSessions->count() }} / {{ $activeActivity ? min((int) $activeActivity->max_sessions, 4) : 0 }} sesi)
                            </small>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($activeSessions->isEmpty())
                            <div class="text-center text-muted py-4">
                                <i class="fa fa-clock fa-2x mb-2 opacity-4"></i>
                                <p class="text-sm mb-0">Belum ada sesi yang diatur Admin untuk kegiatan aktif ini.</p>
                            </div>
                        @else
                            <ul class="list-group list-group-flush">
                                @foreach ($activeSessions as $sess)
                                    @php
                                        $att = $activityAttendancesBySession->get($sess->session_number);
                                        $isPkkmbSesi1Offline = $activeActivity?->isPkkmb()
                                            && (int) $sess->session_number === 1
                                            && $todayMode === 'offline';
                                    @endphp
                                    <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="font-weight-bold text-sm">
                                                Sesi {{ $sess->session_number }} &mdash; {{ $sess->name }}
                                            </div>
                                            <div class="text-xs text-muted">
                                                {{ $sess->session_date?->format('d-m-Y') ?? 'Fleksibel' }}
                                                @if ($sess->start_time && $sess->end_time)
                                                    &bull; {{ substr($sess->start_time, 0, 5) }} - {{ substr($sess->end_time, 0, 5) }}
                                                @endif
                                            </div>
                                            <div class="mt-1 d-flex flex-wrap gap-1">
                                                <span class="badge bg-gradient-{{ $sess->is_open ? 'info' : 'secondary' }} text-xxs">
                                                    {{ $sess->is_open ? 'Sesi Dibuka' : 'Sesi Ditutup' }}
                                                </span>
                                                @if (! $att && $isPkkmbSesi1Offline)
                                                    <span class="badge bg-gradient-warning text-xxs">Via Petugas Ruangan</span>
                                                @elseif (! $att && $sess->is_open)
                                                    <span class="badge bg-gradient-primary text-xxs">Absen Mandiri (Barcode Petugas)</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            @if ($att)
                                                <span class="badge bg-gradient-{{ $att->status === 'hadir' ? 'success' : 'warning' }}">
                                                    {{ strtoupper($att->status) }}
                                                </span>
                                                <div class="text-xxs text-muted mt-1">{{ $att->registered_at?->format('d/m H:i') }}</div>
                                            @else
                                                <span class="badge bg-gradient-light text-dark">Belum Absen</span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($todayMode === 'online' && $student->room?->meeting_link)
                            <hr class="horizontal dark my-3">
                            <a href="{{ $student->room->meeting_link }}" target="_blank" rel="noopener noreferrer"
                                class="btn btn-info btn-sm w-100 mb-0">
                                <i class="fa fa-video me-1"></i> Buka Link Zoom / Meet Ruangan
                            </a>
                        @endif

                        @if ($todayMode === 'offline' && $student->room?->location?->hasCoordinates())
                            <hr class="horizontal dark my-3">
                            <a href="https://www.google.com/maps?q={{ $student->room->location->latitude }},{{ $student->room->location->longitude }}"
                                target="_blank" class="btn btn-warning btn-sm w-100 mb-0">
                                <i class="fa fa-map-marker-alt me-1"></i> Lihat Peta {{ $student->room->location->name }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        let html5QrCode = null;
        let scanning = false;

        function captureStudentGps() {
            if (!navigator.geolocation) {
                $('#gpsScanBadge').removeClass('bg-gradient-secondary').addClass('bg-gradient-warning').text('GPS Tidak Didukung');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    $('.scan-lat').val(pos.coords.latitude.toFixed(7));
                    $('.scan-lng').val(pos.coords.longitude.toFixed(7));
                    $('#gpsScanBadge').removeClass('bg-gradient-secondary bg-gradient-warning').addClass('bg-gradient-success').text('GPS Siap');
                },
                () => {
                    $('#gpsScanBadge').removeClass('bg-gradient-secondary bg-gradient-success').addClass('bg-gradient-warning').text('GPS Nonaktif');
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        function startCameraScanner() {
            if (scanning) return;
            if (typeof Html5Qrcode === 'undefined') {
                Swal.fire('Gagal', 'Pustaka scanner QR belum termuat. Periksa koneksi internet Anda.', 'error');
                return;
            }
            html5QrCode = new Html5Qrcode("qr-reader");
            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 250, height: 250 } },
                (decodedText) => {
                    stopCameraScanner();
                    $('#scanned_token').val(decodedText);
                    $('#autoScannerForm').submit();
                },
                () => {}
            ).then(() => {
                scanning = true;
                $('#btnStartScan').addClass('d-none');
                $('#btnStopScan').removeClass('d-none');
            }).catch((err) => {
                Swal.fire('Kamera Tidak Tersedia', 'Izinkan akses kamera pada browser Anda (' + err + ')', 'error');
            });
        }

        function stopCameraScanner() {
            if (html5QrCode && scanning) {
                html5QrCode.stop().then(() => {
                    scanning = false;
                    $('#btnStartScan').removeClass('d-none');
                    $('#btnStopScan').addClass('d-none');
                }).catch(() => {});
            }
        }

        $(document).ready(function () {
            captureStudentGps();
        });
    </script>
@endpush
