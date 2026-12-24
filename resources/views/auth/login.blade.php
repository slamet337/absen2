@extends('layouts.auth')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card bg-dark shadow-lg border-0">
                <div class="card-body px-lg-5 py-lg-5">
                    <div class="text-center text-muted mb-4">
                        <img src="{{ asset('assets/img/logo.png') }}" width="80" alt="Logo" class="mb-2">
                        <h2 class="text-white mb-0">Log In</h2>
                        <small class="text-light opacity-7">Masukkan Username (Admin/Petugas) atau NIM (Mahasiswa)</small>
                    </div>

                    <form role="form" action="{{ route('login.process') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <input class="form-control @error('username') is-invalid @enderror"
                                placeholder="Username / NIM" name="username" type="text" value="{{ old('username') }}" required autofocus>
                            @error('username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <input class="form-control @error('password') is-invalid @enderror"
                                placeholder="Password" name="password" type="password" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label text-light" for="remember">Ingat saya</label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-light">Sign In</button>
                            <a href="{{ route('signup') }}" class="btn btn-outline-light">Daftar Mahasiswa Baru</a>
                            <a href="{{ route('home') }}" class="btn btn-link text-light text-sm">Kembali ke Beranda</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
