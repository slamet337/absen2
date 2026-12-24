<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak | Kemahasiswaan Untad</title>
    <link href="{{ asset('assets/admin/css/argon-dashboard.min.css?v=2.0.4') }}" rel="stylesheet" />
</head>

<body class="bg-gray-100 min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow-lg text-center p-5" style="max-width: 480px;">
        <div class="mb-3">
            <img src="{{ asset('assets/img/logo.png') }}" width="80" alt="Logo">
        </div>
        <h1 class="display-3 font-weight-bolder text-danger mb-1">403</h1>
        <h4 class="mb-3">Akses Ditolak</h4>
        <p class="text-muted mb-4">
            Anda tidak memiliki izin untuk mengakses halaman ini, atau jadwal presensi untuk ruangan Anda belum dibuka.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary">
                Kembali ke {{ auth()->check() ? 'Dashboard' : 'Login' }}
            </a>
        </div>
    </div>
</body>

</html>
