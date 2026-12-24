<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Sertifikat | Kemahasiswaan Untad</title>
    <link href="{{ asset('assets/admin/css/argon-dashboard.min.css?v=2.0.4') }}" rel="stylesheet" />
</head>

<body class="bg-gray-100 min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card shadow-lg border-0" style="max-width: 560px; width: 100%;">
        <div class="card-body p-4 p-md-5 text-center">
            <img src="{{ asset('assets/img/logo.png') }}" width="72" alt="Logo UNTAD" class="mb-3">
            @if ($certificate)
                <div class="mb-2">
                    <span class="badge bg-gradient-success px-3 py-2">SERTIFIKAT VALID &amp; TERVERIFIKASI</span>
                </div>
                <h4 class="mt-2 mb-1">{{ $certificate->student?->name }}</h4>
                <p class="text-muted mb-4">NIM: <strong>{{ $certificate->student?->nim }}</strong></p>

                <div class="text-start bg-light rounded p-3 mb-4 text-sm">
                    <div class="mb-2"><strong>Nomor Sertifikat:</strong> {{ $certificate->certificate_number }}</div>
                    <div class="mb-2"><strong>Kegiatan:</strong> {{ $certificate->activity?->name }}</div>
                    <div class="mb-2"><strong>Program Studi:</strong> {{ $certificate->student?->studyProgram?->name ?? '-' }}</div>
                    <div class="mb-2"><strong>Fakultas:</strong> {{ $certificate->student?->faculty?->name ?? '-' }}</div>
                    <div class="mb-0"><strong>Tanggal Terbit:</strong> {{ $certificate->issued_at?->format('d-m-Y H:i') }}</div>
                </div>
            @else
                <div class="mb-2">
                    <span class="badge bg-gradient-danger px-3 py-2">SERTIFIKAT TIDAK DITEMUKAN</span>
                </div>
                <h4 class="mt-2 mb-2">Data Sertifikat Tidak Valid</h4>
                <p class="text-muted mb-4">Kode verifikasi sertifikat tidak terdaftar pada sistem Kemahasiswaan Universitas Tadulako.</p>
            @endif

            <a href="{{ route('home') }}" class="btn btn-primary btn-sm">Kembali ke Beranda</a>
        </div>
    </div>
</body>

</html>
