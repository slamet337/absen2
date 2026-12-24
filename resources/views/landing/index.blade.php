<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Kemahasiswaan Universitas Tadulako</title>

    <link href="{{ asset('assets/img/logo.png') }}" rel="icon">
    <link href="{{ asset('assets/img/logo.png') }}" rel="apple-touch-icon">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Dosis:300,400,500,600,700|Lato:300,300i,400,400i,700,700i" rel="stylesheet">

    <link href="{{ asset('assets/landing/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/landing/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/landing/vendor/boxicons/css/boxicons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/landing/vendor/glightbox/css/glightbox.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/landing/vendor/swiper/swiper-bundle.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/landing/css/style.css') }}" rel="stylesheet">
</head>

<body>
    <header id="header" class="fixed-top">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="{{ route('home') }}" class="logo">Kemahasiswaan Universitas Tadulako</a>
            <nav id="navbar" class="navbar">
                <ul>
                    @auth
                        <li><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                    @else
                        <li><a class="nav-link" href="{{ route('login') }}">Login</a></li>
                        <li><a class="nav-link" href="{{ route('signup') }}">Daftar</a></li>
                    @endauth
                </ul>
                <i class="bi bi-list mobile-nav-toggle"></i>
            </nav>
        </div>
    </header>

    <section id="hero" class="d-flex align-items-center">
        <div class="container mt-5">
            <div class="row mt-5">
                <div class="col-lg-6 pt-5 pt-lg-0 order-2 order-lg-1 flex-column justify-content-center">
                    <h1>Welcome To<br>Kemahasiswaan Untad</h1>
                    <h2>
                        Website ini menampilkan informasi dan layanan registrasi/absensi kegiatan Kemahasiswaan pada Universitas Tadulako
                        @if ($activeActivity)
                            (Kegiatan Aktif: <strong>{{ $activeActivity->name }}</strong>)
                        @endif.
                    </h2>
                    <div>
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-get-started scrollto">
                            {{ auth()->check() ? 'Buka Dashboard' : 'Get Started' }}
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 order-1 order-lg-2 hero-img">
                    <img src="{{ asset('assets/landing/img/hero-img.png') }}" class="img-fluid" alt="Hero">
                </div>
            </div>
        </div>
    </section>

    <main id="main">
        <section id="count" class="section-bg">
            <div class="container mt-5">
                <div class="section-title">
                    <h2>Jumlah Data</h2>
                    <p>Statistik Peserta {{ $activeActivity?->name ?? 'Kemahasiswaan' }}</p>
                </div>

                <div class="row counters position-relative">
                    <div class="col-lg-4 col-6 text-center">
                        <h1 data-purecounter-start="0" data-purecounter-end="{{ $mhs }}" data-purecounter-duration="1" class="purecounter text-primary">{{ $mhs }}</h1>
                        <p>Mahasiswa</p>
                    </div>
                    <div class="col-lg-4 col-6 text-center">
                        <h1 data-purecounter-start="0" data-purecounter-end="{{ $registed }}" data-purecounter-duration="1" class="purecounter text-primary">{{ $registed }}</h1>
                        <p>Sudah Registrasi</p>
                    </div>
                    <div class="col-lg-4 col-12 text-center">
                        <h1 data-purecounter-start="0" data-purecounter-end="{{ $unregist }}" data-purecounter-duration="1" class="purecounter text-primary">{{ $unregist }}</h1>
                        <p>Belum Registrasi</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer id="footer">
        <div class="container py-4">
            <div class="copyright">
                <span>{{ date('Y') }}</span> &copy; Copyright <strong>Kemahasiswaan Universitas Tadulako</strong>
            </div>
        </div>
    </footer>

    <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

    <script src="{{ asset('assets/landing/vendor/purecounter/purecounter_vanilla.js') }}"></script>
    <script src="{{ asset('assets/landing/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/landing/vendor/glightbox/js/glightbox.min.js') }}"></script>
    <script src="{{ asset('assets/landing/vendor/isotope-layout/isotope.pkgd.min.js') }}"></script>
    <script src="{{ asset('assets/landing/vendor/swiper/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets/landing/js/main.js') }}"></script>
</body>

</html>
