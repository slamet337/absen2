@extends('layouts.app')

@section('content')
    <div class="row">
        <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Ruangan Tugas</p>
                                <h3 class="font-weight-bolder mt-1">{{ $room?->code ?? 'Belum Diatur' }}</h3>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-primary shadow-primary text-center rounded-circle">
                                <i class="ni ni-building text-white text-sm opacity-10"></i>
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
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Peserta di Ruangan</p>
                                <h1 class="font-weight-bolder">{{ $roomStudentsCount }}</h1>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-danger shadow-danger text-center rounded-circle">
                                <i class="ni ni-single-02 text-lg opacity-10"></i>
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
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Sudah Registrasi</p>
                                <h1 class="font-weight-bolder">{{ $registed }}</h1>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-success shadow-success text-center rounded-circle">
                                <i class="ni ni-check-bold text-lg opacity-10"></i>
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
                                Selamat datang di panel Petugas. Anda ditugaskan pada ruangan
                                <strong>{{ $room ? $room->code . ' (' . $room->name . ')' : 'Belum ditetapkan' }}</strong>
                                untuk kegiatan <strong>{{ $activeActivity?->name ?? '-' }}</strong>.
                            </p>
                            <a href="{{ route('registrasi.index') }}" class="btn btn-primary">Mulai Registrasi Peserta</a>
                        </div>
                        <div class="col-lg-3 text-center">
                            <img src="{{ asset('assets/img/logo.png') }}" style="max-width: 160px;" alt="Logo">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
