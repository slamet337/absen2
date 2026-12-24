<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Absen | {{ $qrToken->isGlobal() ? 'Semua Ruangan' : $qrToken->room?->code }} - Sesi {{ $qrToken->session_number }}</title>
    <link href="{{ asset('assets/admin/css/argon-dashboard.min.css?v=2.0.4') }}" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <style>
        body { background: linear-gradient(135deg, #1a2a6c 0%, #2c3e50 100%); min-height: 100vh; }
        .qr-box { background: #fff; border-radius: 1.25rem; padding: 1.25rem; display: inline-block; box-shadow: 0 20px 50px rgba(0,0,0,0.3); }
        .countdown-big { font-size: 3.2rem; font-weight: 800; letter-spacing: 2px; line-height: 1; }
    </style>
</head>

<body class="py-4 px-3">
    <div class="container-fluid" style="max-width: 1200px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <a href="{{ route('qr-absen.manage') }}" class="btn btn-outline-light btn-sm mb-0">
                <i class="fa fa-arrow-left me-1"></i> Kembali ke Panel QR
            </a>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light btn-sm mb-0" onclick="copyScanUrl()">
                    <i class="fa fa-copy me-1"></i> Salin Link Absen
                </button>
                @if ($qrToken->isActive())
                    <form action="{{ route('qr-absen.revoke', $qrToken) }}" method="POST"
                        onsubmit="return confirm('Tutup QR Absen ini sekarang?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-danger btn-sm mb-0">
                            <i class="fa fa-ban me-1"></i> Tutup QR Sekarang
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="row g-4 align-items-stretch">
            <!-- Panel QR Besar -->
            <div class="col-lg-7">
                <div class="card shadow-lg border-0 h-100 text-center">
                    <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-center align-items-center">
                        <div class="mb-2 d-flex flex-wrap justify-content-center gap-2">
                            <span class="badge bg-gradient-primary px-3 py-2">
                                {{ $qrToken->activity?->name }}
                            </span>
                            <span class="badge bg-gradient-{{ $qrToken->modeBadgeClass() }} px-3 py-2">
                                {{ $qrToken->modeLabel() }}
                            </span>
                            @if ($qrToken->require_gps)
                                <span class="badge bg-gradient-success px-3 py-2">
                                    {{ $qrToken->isGlobal() ? 'GPS Wajib (Khusus Offline)' : 'GPS Radius Wajib' }}
                                </span>
                            @endif
                        </div>

                        <h2 class="font-weight-bolder mb-0 mt-1">
                            @if ($qrToken->isGlobal())
                                Semua Ruangan (Bersamaan)
                            @else
                                Ruangan {{ $qrToken->room?->code }}
                                @if ($qrToken->room?->resolvedShiftGroup())
                                    (Kode {{ $qrToken->room->resolvedShiftGroup() }})
                                @endif
                            @endif
                        </h2>
                        <p class="text-muted mb-3">
                            @if ($qrToken->isGlobal())
                                {{ $qrToken->mode === 'online' ? 'Khusus Peserta ONLINE (Sesi 1)' : 'Peserta OFFLINE & ONLINE (Bersamaan)' }} &mdash;
                            @else
                                {{ $qrToken->room?->location?->name ?? $qrToken->room?->gugus ?? '' }} &mdash;
                            @endif
                            <strong>Sesi {{ $qrToken->session_number }}</strong>
                            @if ($qrToken->session) ({{ $qrToken->session->name }}) @endif
                        </p>

                        <div class="qr-box mb-3 {{ ! $qrToken->isActive() ? 'opacity-25' : '' }}" id="qrImageBox">
                            <img src="{{ $qrCode }}" alt="QR Absen" style="width: 320px; height: 320px; max-width: 100%;">
                        </div>

                        <div class="mb-1 text-uppercase text-xs text-muted font-weight-bold">Sisa Waktu Scan</div>
                        <div id="countdownTimer" class="countdown-big {{ $qrToken->isActive() ? 'text-primary' : 'text-danger' }}">
                            {{ $qrToken->isActive() ? '--:--' : ($qrToken->isRevoked() ? 'DITUTUP' : 'Expired') }}
                        </div>
                        <small class="text-muted mt-2">
                            Durasi: {{ $qrToken->duration_minutes }} menit &bull; Berakhir pukul {{ $qrToken->expires_at->format('H:i:s') }}
                        </small>
                    </div>
                </div>
            </div>

            <!-- Panel Daftar Hadir Live -->
            <div class="col-lg-5">
                <div class="card shadow-lg border-0 h-100">
                    <div class="card-header bg-white pb-2 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Peserta Sudah Scan</h6>
                            <small class="text-muted">Otomatis diperbarui setiap 4 detik</small>
                        </div>
                        <span class="badge bg-gradient-success fs-6 px-3 py-2" id="scannedCount">{{ $attendees->count() }}</span>
                    </div>
                    <div class="card-body pt-2" style="max-height: 520px; overflow-y: auto;">
                        <ul class="list-group list-group-flush" id="attendeeList">
                            @forelse ($attendees as $att)
                                @php
                                    $attNotes = (string) ($att->notes ?? '');
                                    $attMode = str_contains($attNotes, '(ONLINE)') ? 'ONLINE' : (str_contains($attNotes, '(OFFLINE)') ? 'OFFLINE' : null);
                                    $attRoom = $att->room?->code ?? $att->student?->room?->code;
                                @endphp
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="font-weight-bold text-sm">{{ $att->student?->name }}</div>
                                        <small class="text-muted">
                                            {{ $att->student?->nim }}
                                            @if ($attRoom) &bull; {{ $attRoom }} @endif
                                            @if ($attMode)
                                                <span class="badge bg-gradient-{{ $attMode === 'ONLINE' ? 'info' : 'warning' }} text-xxs ms-1">{{ $attMode }}</span>
                                            @endif
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-gradient-success">{{ $att->registered_at?->format('H:i:s') }}</span>
                                        @if ($att->distance_meters !== null)
                                            <div class="text-xxs text-muted">{{ $att->distance_meters }}m</div>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="list-group-item text-center text-muted py-5">
                                    Belum ada mahasiswa yang memindai QR ini.
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const statusUrl = @json(route('qr-absen.status', $qrToken));
        const scanUrl = @json($scanUrl);
        let remaining = {{ $qrToken->remainingSeconds() }};
        let isActive = {{ $qrToken->isActive() ? 'true' : 'false' }};
        let isRevoked = {{ $qrToken->isRevoked() ? 'true' : 'false' }};

        function copyScanUrl() {
            navigator.clipboard?.writeText(scanUrl).then(() => {
                alert('Link QR Absen berhasil disalin!');
            });
        }

        function renderCountdown() {
            const el = document.getElementById('countdownTimer');
            const box = document.getElementById('qrImageBox');
            if (!isActive || remaining <= 0) {
                el.classList.remove('text-primary');
                el.classList.add('text-danger');
                el.textContent = isRevoked ? 'DITUTUP' : 'Expired';
                box.classList.add('opacity-25');
                return;
            }
            const m = Math.floor(remaining / 60);
            const s = remaining % 60;
            el.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }

        function refreshStatus() {
            fetch(statusUrl, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => {
                    isActive = data.active;
                    isRevoked = data.revoked;
                    remaining = data.remaining_seconds;
                    document.getElementById('scannedCount').textContent = data.scanned_count;
                    renderCountdown();

                    const list = document.getElementById('attendeeList');
                    if (data.attendees.length === 0) {
                        list.innerHTML = '<li class="list-group-item text-center text-muted py-5">Belum ada mahasiswa yang memindai QR ini.</li>';
                        return;
                    }
                    list.innerHTML = data.attendees.map(a => `
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="font-weight-bold text-sm">${a.name ?? ''}</div>
                                <small class="text-muted">
                                    ${a.nim ?? ''}${a.room_code ? ` &bull; ${a.room_code}` : ''}
                                    ${a.mode ? `<span class="badge bg-gradient-${a.mode === 'ONLINE' ? 'info' : 'warning'} text-xxs ms-1">${a.mode}</span>` : ''}
                                </small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-gradient-success">${a.time ?? ''}</span>
                                ${a.distance !== null ? `<div class="text-xxs text-muted">${a.distance}m</div>` : ''}
                            </div>
                        </li>
                    `).join('');
                })
                .catch(() => {});
        }

        renderCountdown();
        setInterval(() => {
            if (isActive && remaining > 0) {
                remaining--;
                renderCountdown();
            }
        }, 1000);
        setInterval(refreshStatus, 4000);
    </script>
</body>

</html>
