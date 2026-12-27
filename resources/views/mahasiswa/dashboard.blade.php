@extends('layouts.app')

@section('content')
    <div class="row">
        <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Mahasiswa</p>
                                <h1 class="font-weight-bolder">{{ $mhs }}</h1>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-primary shadow-primary text-center rounded-circle">
                                <i class="ni ni-single-02 text-white text-sm opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Ruangan Anda</p>
                                <h3 class="font-weight-bolder mt-1">{{ $ruangan }}</h3>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-danger shadow-danger text-center rounded-circle">
                                <i class="ni ni-collection text-lg opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-sm-6">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Gugus</p>
                                <h3 class="font-weight-bolder mt-1">{{ $gugus }}</h3>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-success shadow-success text-center rounded-circle">
                                <i class="ni ni-ruler-pencil text-lg opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-lg-12 mb-lg-0 mb-4">
            <div class="card z-index-2 h-100">
                <div class="card-header pb-0 pt-3 mb-3 bg-transparent">
                    <div class="row align-items-center">
                        <div class="col-lg-9">
                            <h3 class="text-capitalize">Kemahasiswaan Universitas Tadulako</h3>
                            <p>
                                Aplikasi Absensi Kemahasiswaan digunakan untuk mencatat kehadiran peserta dalam kegiatan
                                <strong>{{ $activeActivity?->name ?? 'PKKMB' }}</strong>, mengelola surat pernyataan, mencetak ID Card,
                                serta mengakses link kelas/Zoom.
                            </p>
                            <div class="mb-2">
                                Status Verifikasi Data (ID Card):
                                @if ($student?->is_verified)
                                    <span class="badge bg-gradient-success">Data Cocok (Bisa Cetak ID Card)</span>
                                @else
                                    <span class="badge bg-gradient-danger">Belum Cocok (ID Card Terkunci)</span>
                                @endif
                            </div>
                            <div class="mb-2">
                                Mode Hari Ini:
                                @if ($todayMode)
                                    <span class="badge bg-gradient-{{ $todayMode === 'offline' ? 'warning' : 'info' }}">
                                        {{ strtoupper($todayMode) }} {{ $todayMode === 'online' ? '(Zoom / Meet)' : '(Tatap Muka)' }}
                                    </span>
                                    @if ($isPsdkuOnlineOnly)
                                        <span class="badge bg-gradient-info">Khusus Online (PSDKU)</span>
                                    @elseif ($shiftGroup)
                                        <span class="badge bg-gradient-primary">Kode {{ $shiftGroup }}</span>
                                    @endif
                                @else
                                    <span class="badge bg-gradient-secondary">Belum Ada Jadwal</span>
                                @endif
                            </div>
                            <div class="mb-3">
                                Status Kepesertaan Kegiatan Aktif:
                                @if ($isRegisteredForActiveActivity ?? true)
                                    <span class="badge bg-gradient-success">Terdaftar ({{ $activeActivity?->name }})</span>
                                @else
                                    <span class="badge bg-gradient-danger">Tidak Terdaftar di {{ $activeActivity?->name }}</span>
                                @endif
                            </div>
                            <div class="mb-3">
                                Status Registrasi Hari Ini:
                                @if ($hasRegisteredToday)
                                    <span class="badge bg-gradient-success">Sudah Registrasi</span>
                                @else
                                    <span class="badge bg-gradient-warning">Belum Registrasi</span>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('mahasiswa.profil') }}" class="btn btn-primary btn-sm mb-0">Buka Profil &amp; Berkas</a>
                            </div>
                        </div>
                        <div class="col-lg-3 text-center">
                            <img src="{{ asset('assets/img/logo.png') }}" style="max-width: 160px;" alt="Logo">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (! empty($rotationSchedule))
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h6 class="mb-0">
                            Jadwal Rotasi Online / Offline Anda
                            @if ($isPsdkuOnlineOnly)
                                <span class="badge bg-gradient-info ms-1">Khusus Online (PSDKU)</span>
                            @elseif ($shiftGroup)
                                <span class="badge bg-gradient-primary ms-1">Kelompok Kode {{ $shiftGroup }}</span>
                            @endif
                        </h6>
                        <small class="text-muted">
                            @if ($isPsdkuOnlineOnly)
                                Mahasiswa PSDKU Tojo Una-Una &amp; PSDKU Morowali mengikuti kegiatan <strong>{{ $activeActivity?->name }}</strong> secara <strong>ONLINE penuh (tidak ada sesi offline)</strong>.
                            @else
                                Aturan: Hari ke-1 <strong>Kode A = Offline</strong> &amp; <strong>Kode B = Online</strong>, Hari ke-2 bergantian.
                            @endif
                        </small>
                    </div>
                    <div class="card-body">
                        @php
                            $rotCol = match (count($rotationSchedule)) {
                                1 => 'col-12',
                                2 => 'col-md-6',
                                3 => 'col-md-4',
                                default => 'col-md-6 col-xl-3',
                            };
                        @endphp
                        <div class="row g-3">
                            @foreach ($rotationSchedule as $day)
                                <div class="{{ $rotCol }}">
                                    <div class="border rounded p-3 h-100 {{ $day['is_today'] ? 'border-primary bg-light' : '' }}">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <h6 class="mb-0">Hari ke-{{ $day['day'] }}</h6>
                                                <small class="text-muted">{{ $day['date']->format('d M Y') }}</small>
                                            </div>
                                            <div>
                                                @if ($day['is_today'])
                                                    <span class="badge bg-gradient-dark me-1">Hari Ini</span>
                                                @endif
                                                <span class="badge bg-gradient-{{ $day['mode'] === 'offline' ? 'warning' : 'info' }} px-3 py-2">
                                                    {{ strtoupper($day['mode']) }}
                                                </span>
                                            </div>
                                        </div>
                                        @if ($day['mode'] === 'online')
                                            <p class="text-xs text-muted mb-2">Ikuti kegiatan secara daring melalui Zoom / Google Meet ruangan Anda.</p>
                                            @if ($student?->room?->meeting_link)
                                                <a href="{{ $student->room->meeting_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-info btn-xs mb-0">
                                                    <i class="fa fa-video me-1"></i> Buka Link Zoom / Meet
                                                </a>
                                            @endif
                                        @else
                                            <p class="text-xs text-muted mb-2">
                                                Hadir tatap muka di <strong>{{ $student?->room?->location?->name ?? $gugus }}</strong> (Ruangan {{ $ruangan }}).
                                            </p>
                                            @if ($student?->room?->location?->hasCoordinates())
                                                <a href="https://www.google.com/maps?q={{ $student->room->location->latitude }},{{ $student->room->location->longitude }}"
                                                    target="_blank" class="btn btn-warning btn-xs mb-0">
                                                    <i class="fa fa-map-marker-alt me-1"></i> Lihat Peta Lokasi
                                                </a>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($activeActivity && $activeSessions->isNotEmpty())
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h6 class="mb-0">Daftar Sesi Kegiatan Aktif &mdash; {{ $activeActivity->name }}</h6>
                        <small class="text-muted">Mengikuti pengaturan sesi dari Admin ({{ $activeSessions->count() }} dari maks {{ min((int) $activeActivity->max_sessions, 4) }} sesi).</small>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            @foreach ($activeSessions as $sess)
                                @php
                                    $att = $activityAttendancesBySession->get($sess->session_number);
                                    $isRegistered = $isRegisteredForActiveActivity ?? true;
                                    $isPkkmbSesi1Offline = $activeActivity->isPkkmb()
                                        && (int) $sess->session_number === 1
                                        && $todayMode === 'offline';
                                    $canSelfScan = $isRegistered && ! $att && $sess->is_open && ! $isPkkmbSesi1Offline;
                                @endphp
                                <div class="col-md-6 col-xl-3">
                                    <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between {{ $canSelfScan ? 'border-primary bg-light' : '' }}">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <span class="badge bg-gradient-primary">Sesi {{ $sess->session_number }}</span>
                                                <span class="badge bg-gradient-{{ $sess->is_open ? 'info' : 'secondary' }} text-xxs">
                                                    {{ $sess->is_open ? 'Dibuka' : 'Ditutup' }}
                                                </span>
                                            </div>
                                            <div class="font-weight-bold text-sm mt-2">{{ $sess->name }}</div>
                                            <div class="text-xs text-muted mb-2">
                                                {{ $sess->session_date?->format('d M Y') ?? 'Fleksibel' }}
                                                @if ($sess->start_time && $sess->end_time)
                                                    <br>{{ substr($sess->start_time, 0, 5) }} - {{ substr($sess->end_time, 0, 5) }}
                                                @endif
                                            </div>
                                        </div>

                                        <div>
                                            @if ($att)
                                                <span class="badge bg-gradient-{{ $att->status === 'hadir' ? 'success' : 'warning' }}">
                                                    {{ strtoupper($att->status) }}
                                                </span>
                                            @elseif (! $isRegistered)
                                                <span class="badge bg-gradient-danger text-wrap">Tidak Terdaftar</span>
                                                <div class="text-xxs text-muted mt-1">
                                                    NIM Anda belum ada di data master kegiatan ini.
                                                </div>
                                            @elseif ($isPkkmbSesi1Offline)
                                                <span class="badge bg-gradient-warning text-wrap">Via Petugas Ruangan</span>
                                                <div class="text-xxs text-muted mt-1">
                                                    Petugas scan barcode / ID Card di menu Registrasi.
                                                </div>
                                            @elseif ($canSelfScan)
                                                <a href="{{ route('qr-absen.scan') }}" class="btn btn-primary btn-xs w-100 mb-1">
                                                    <i class="fa fa-qrcode me-1"></i> Absen Mandiri (Scan Barcode)
                                                </a>
                                                <div class="text-xxs text-muted">
                                                    Gunakan barcode dari petugas ruangan Anda.
                                                </div>
                                            @else
                                                <span class="badge bg-gradient-light text-dark">Belum Absen</span>
                                                <div class="text-xxs text-muted mt-1">
                                                    Menunggu Admin membuka sesi.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
