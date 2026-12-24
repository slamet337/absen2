<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Kemahasiswaan | {{ $title ?? 'Auth' }}</title>
    <link href="{{ asset('assets/img/logo.png') }}" rel="icon" type="image/png">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/argon-dashboard.min.css?v=2.0.4') }}" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-light min-vh-100 d-flex flex-column justify-content-between">
    <main class="main-content flex-grow-1 d-flex align-items-center py-5">
        <div class="container">
            @yield('content')
        </div>
    </main>

    <footer class="py-3 bg-dark text-white">
        <div class="container text-center">
            <small>{{ date('Y') }} &copy; Kemahasiswaan Universitas Tadulako</small>
        </div>
    </footer>

    @if (session('swal'))
        <script>
            Swal.fire(@json(session('swal')));
        </script>
    @endif

    @stack('scripts')
</body>

</html>
