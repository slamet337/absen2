@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="row">
            <!-- Form Buat QR Absen Berwaktu -->
            <div class="col-lg-5 mb-4">
                <div class="card h-100">
                    <div class="card-header pb-0">
                        <h6 class="mb-0"><i class="fa fa-qrcode me-1 text-primary"></i> Buat QR Absen Berwaktu</h6>
                        <small class="text-muted">
                            Kegiatan Aktif: <strong>{{ $activeActivity?->name ?? 'Belum ada' }}</strong>
                        </small>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('qr-absen.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="scope" id="scope" value="room">

                            <div class="mb-3" id="roomSelectGroup">
                                <label for="room_id" class="form-label">Ruangan (Barcode dari Petugas Ruangan)</label>
                                <select class="form-select" name="room_id" id="room_id" required>
                                    @foreach ($rooms as $room)
                                        @php
                                            $group = $room->resolvedShiftGroup();
                                            $modeToday = $room->modeToday($activeActivity);
                                        @endphp
                                        <option value="{{ $room->id }}" data-mode="{{ $modeToday }}">
                                            {{ $room->code }} - {{ $room->name }}
                                            @if ($group) (Kode {{ $group }} | Hari ini: {{ strtoupper($modeToday) }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="session_number" class="form-label">Sesi Absen (Maks {{ $maxSessions }} Sesi)</label>
                                <select class="form-select" name="session_number" id="session_number" required>
                                    @if ($sessions->isNotEmpty())
                                        @foreach ($sessions as $sess)
                                            <option value="{{ $sess->session_number }}" {{ ! $sess->is_open && ! auth()->user()->isAdmin() ? 'disabled' : '' }}>
                                                Sesi {{ $sess->session_number }} - {{ $sess->name }}
                                                {{ $sess->is_open ? '(Dibuka)' : '(Ditutup)' }}
                                            </option>
                                        @endforeach
                                    @else
                                        @for ($i = 1; $i <= $maxSessions; $i++)
                                            <option value="{{ $i }}">Sesi {{ $i }}</option>
                                        @endfor
                                    @endif
                                </select>
                                <div class="mt-2" id="roomModeHint"></div>
                            </div>

                            <div class="mb-3">
                                <label for="duration_minutes" class="form-label">Batas Waktu Scan (Menit)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="duration_minutes" id="duration_minutes"
                                        value="{{ old('duration_minutes', 10) }}" min="1" max="180" required>
                                    <span class="input-group-text">menit</span>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    @foreach ([5, 10, 15, 30, 60] as $preset)
                                        <button type="button" class="btn btn-outline-secondary btn-xs mb-0"
                                            onclick="$('#duration_minutes').val({{ $preset }})">{{ $preset }} mnt</button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="form-check form-switch mb-3" id="gpsRequirementGroup">
                                <input class="form-check-input" type="checkbox" id="require_gps" name="require_gps" value="1" checked>
                                <label class="form-check-label" for="require_gps">
                                    Wajibkan GPS dalam radius lokasi (khusus peserta <strong>OFFLINE</strong>)
                                </label>
                            </div>

                            @if ($isPkkmbActive)
                                <div class="alert alert-light border text-xs mb-3">
                                    <strong>Aturan Scan Barcode Kegiatan PKKMB:</strong><br>
                                    • <strong>Hari 1 Offline — Sesi 1:</strong> <strong>petugas ruangan</strong> yang scan barcode / ID Card mahasiswa di menu <a href="{{ route('registrasi.index') }}" class="font-weight-bold text-primary">Registrasi</a>.<br>
                                    • <strong>Sesi 2–4 Offline (jika sesi terbuka):</strong> mahasiswa absen mandiri dengan scan barcode dari <strong>petugas ruangan</strong>.<br>
                                    • <strong>Sesi 1–4 Online (termasuk PSDKU):</strong> mahasiswa scan barcode berwaktu dari <strong>petugas ruangan</strong> (Sesi 1 Online tetap diberi batas waktu menit).<br>
                                    <span class="text-muted">Peserta ONLINE (Zoom/Meet &amp; PSDKU) otomatis bebas validasi GPS.</span>
                                </div>
                            @else
                                <div class="alert alert-light text-xs mb-3">
                                    <strong>Aturan Rotasi Kode A / B:</strong><br>
                                    • Hari ke-1: <strong>Kode A = OFFLINE</strong>, <strong>Kode B = ONLINE</strong><br>
                                    • Hari ke-2: <strong>Kode A = ONLINE</strong>, <strong>Kode B = OFFLINE</strong><br>
                                    <span class="text-muted">Untuk sesi ONLINE (Zoom/Meet), validasi radius GPS otomatis dinonaktifkan.</span>
                                </div>
                            @endif

                            <button type="submit" class="btn btn-primary w-100 mb-0" id="btnSubmitQr">
                                <i class="fa fa-qrcode me-1"></i> Generate &amp; Tampilkan QR
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- QR Sedang Aktif -->
            <div class="col-lg-7 mb-4">
                <div class="card h-100">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">QR Absen Sedang Aktif ({{ $activeTokens->count() }})</h6>
                        <a href="{{ route('registrasi.index') }}" class="btn btn-outline-primary btn-xs mb-0">Input Manual</a>
                    </div>
                    <div class="card-body">
                        @if ($activeTokens->isEmpty())
                            <div class="text-center py-5 text-muted">
                                <i class="fa fa-qrcode fa-3x mb-2 opacity-4"></i>
                                <p class="mb-0">Belum ada QR Absen aktif saat ini.</p>
                                <small>Buat QR baru di panel sebelah kiri untuk mulai absen mahasiswa.</small>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th>Ruangan</th>
                                            <th>Sesi &amp; Mode</th>
                                            <th>Sisa Waktu</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($activeTokens as $token)
                                            <tr>
                                                <td>
                                                    @if ($token->isGlobal())
                                                        <div class="font-weight-bold text-primary">
                                                            <i class="fa fa-globe me-1"></i> Semua Ruangan
                                                        </div>
                                                        <small class="text-muted">QR Bersama (Bersamaan)</small>
                                                    @else
                                                        <div class="font-weight-bold">{{ $token->room?->code }}</div>
                                                        <small class="text-muted">{{ $token->room?->location?->name ?? $token->room?->gugus ?? '-' }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div>Sesi {{ $token->session_number }}</div>
                                                    <span class="badge bg-gradient-{{ $token->modeBadgeClass() }}">
                                                        {{ strtoupper($token->mode === 'hybrid' ? 'OFFLINE & ONLINE' : $token->mode) }}
                                                    </span>
                                                    @if ($token->require_gps)
                                                        <span class="badge bg-gradient-success">GPS Offline</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="font-weight-bold text-success countdown-live"
                                                        data-remaining="{{ $token->remainingSeconds() }}">--:--</div>
                                                    <small class="text-muted">s/d {{ $token->expires_at->format('H:i:s') }}</small>
                                                </td>
                                                <td>
                                                    <a href="{{ route('qr-absen.display', $token) }}" class="btn btn-primary btn-xs mb-1">
                                                        <i class="fa fa-expand me-1"></i> Tampilkan
                                                    </a>
                                                    <form action="{{ route('qr-absen.revoke', $token) }}" method="POST" class="d-inline"
                                                        onsubmit="return confirm('Tutup QR ini sekarang?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-outline-danger btn-xs mb-1">
                                                            <i class="fa fa-ban"></i> Tutup
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat QR Token -->
        <div class="card">
            <div class="card-header pb-0">
                <h6 class="mb-0">Riwayat QR Absen</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="qrHistoryTable">
                        <thead>
                            <tr>
                                <th>Waktu Dibuat</th>
                                <th>Ruangan</th>
                                <th>Sesi</th>
                                <th>Mode</th>
                                <th>Durasi</th>
                                <th>Berakhir</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentTokens as $token)
                                <tr>
                                    <td class="text-xs">{{ $token->created_at?->format('d-m-Y H:i') }}</td>
                                    <td class="font-weight-bold">
                                        @if ($token->isGlobal())
                                            <span class="text-primary">Semua Ruangan</span>
                                        @else
                                            {{ $token->room?->code }}
                                        @endif
                                    </td>
                                    <td>Sesi {{ $token->session_number }}</td>
                                    <td>
                                        <span class="badge bg-gradient-{{ $token->modeBadgeClass() }}">
                                            {{ strtoupper($token->mode === 'hybrid' ? 'OFFLINE & ONLINE' : $token->mode) }}
                                        </span>
                                    </td>
                                    <td>{{ $token->duration_minutes }} menit</td>
                                    <td class="text-xs">{{ $token->expires_at?->format('H:i:s') }}</td>
                                    <td>
                                        @if ($token->isActive())
                                            <span class="badge bg-gradient-success">Aktif</span>
                                        @elseif ($token->isRevoked())
                                            <span class="badge bg-gradient-danger">Ditutup</span>
                                        @else
                                            <span class="badge bg-gradient-secondary">Expired</span>
                                        @endif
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
    <script>
        const isPkkmbActive = {{ $isPkkmbActive ? 'true' : 'false' }};

        function updateModeHint() {
            const scope = $('#scope').val() || 'room';
            const sessionNumber = parseInt($('#session_number').val(), 10) || 1;
            const selected = $('#room_id option:selected');
            const mode = selected.data('mode');

            if (scope === 'all') {
                $('#roomSelectGroup').hide();
                $('#room_id').prop('required', false);
                $('#btnSubmitQr').prop('disabled', false);

                if (isPkkmbActive && sessionNumber === 1) {
                    $('#roomModeHint').html('<span class="badge bg-gradient-info">Sesi 1 Bersama: ONLINE SAJA (Berwaktu)</span> <small class="text-muted d-block mt-1">Mahasiswa Offline Sesi 1 dicatat petugas via Registrasi (bukan QR).</small>');
                    $('#gpsRequirementGroup').hide();
                    $('#require_gps').prop('checked', false);
                } else {
                    $('#roomModeHint').html('<span class="badge bg-gradient-primary">QR Bersama: OFFLINE &amp; ONLINE</span> <small class="text-muted d-block mt-1">Satu QR dipakai bersamaan seluruh ruangan. GPS hanya dicek untuk peserta Offline.</small>');
                    $('#gpsRequirementGroup').show();
                    $('#require_gps').prop('checked', true);
                }
                return;
            }

            $('#roomSelectGroup').show();
            $('#room_id').prop('required', true);
            $('#btnSubmitQr').prop('disabled', false);

            if (mode === 'online') {
                $('#roomModeHint').html('<span class="badge bg-gradient-info">Mode Hari Ini: ONLINE (Zoom / Meet)</span> <small class="text-muted ms-1">Validasi radius GPS otomatis dilewati.</small>');
                $('#gpsRequirementGroup').hide();
                $('#require_gps').prop('checked', false);
            } else if (isPkkmbActive && sessionNumber === 1) {
                $('#roomModeHint').html('<span class="badge bg-gradient-danger">Sesi 1 Offline: Petugas Scan Absen</span> <small class="text-muted d-block mt-1">Untuk yang mendapat Offline Sesi 1, silakan scan ID Card mahasiswa di <a href="{{ route('registrasi.index') }}" class="font-weight-bold text-primary">menu Registrasi</a>. Sesi 2–4 (jika terbuka) mahasiswa scan mandiri barcode dari petugas ruangan.</small>');
                $('#gpsRequirementGroup').hide();
                $('#require_gps').prop('checked', false);
            } else {
                $('#roomModeHint').html('<span class="badge bg-gradient-warning">Mode Hari Ini: OFFLINE (Tatap Muka)</span> <small class="text-muted ms-1">Di lokasi / gugus.</small>');
                $('#gpsRequirementGroup').show();
                $('#require_gps').prop('checked', true);
            }
        }

        function formatMMSS(sec) {
            const m = Math.floor(sec / 60);
            const s = sec % 60;
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }

        $(document).ready(function () {
            $('#qrHistoryTable').DataTable({ order: [[0, 'desc']] });
            updateModeHint();
            $('#scope, #room_id, #session_number').on('change', updateModeHint);

            setInterval(function () {
                $('.countdown-live').each(function () {
                    let rem = parseInt($(this).data('remaining')) || 0;
                    if (rem > 0) {
                        rem--;
                        $(this).data('remaining', rem).text(formatMMSS(rem));
                    } else {
                        $(this).removeClass('text-success').addClass('text-danger').text('Habis');
                    }
                });
            }, 1000);
        });
    </script>
@endpush
