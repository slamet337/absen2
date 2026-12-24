@extends('layouts.auth')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-lg border-0">
                <div class="card-body p-4 p-lg-5">
                    <div class="text-center mb-4">
                        <img src="{{ asset('assets/img/logo.png') }}" width="70" alt="Logo" class="mb-2">
                        <h3 class="mb-0">Daftar Peserta PKKMB</h3>
                        <small class="text-muted">Kemahasiswaan Universitas Tadulako</small>
                    </div>

                    <form action="{{ route('signup.process') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="nim" class="form-label">NIM</label>
                            <input type="text" class="form-control @error('nim') is-invalid @enderror"
                                id="nim" name="nim" value="{{ old('nim') }}" placeholder="Contoh: A1112510001" required>
                            @error('nim')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                id="name" name="name" value="{{ old('name') }}" placeholder="Masukkan nama lengkap" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="faculty_id" class="form-label">Fakultas</label>
                                <select class="form-select @error('faculty_id') is-invalid @enderror" id="faculty_id" name="faculty_id">
                                    <option value="">-- Pilih Fakultas --</option>
                                    @foreach ($faculties as $faculty)
                                        <option value="{{ $faculty->id }}" {{ old('faculty_id') == $faculty->id ? 'selected' : '' }}>
                                            {{ $faculty->code }} - {{ $faculty->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="study_program_id" class="form-label">Program Studi</label>
                                <select class="form-select @error('study_program_id') is-invalid @enderror" id="study_program_id" name="study_program_id">
                                    <option value="">-- Pilih Prodi --</option>
                                    @foreach ($studyPrograms as $sp)
                                        <option value="{{ $sp->id }}" data-faculty="{{ $sp->faculty_id }}" {{ old('study_program_id') == $sp->id ? 'selected' : '' }}>
                                            {{ $sp->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="alert alert-info text-white text-xs py-2 mb-3">
                            <strong>Info Data Matching &amp; Penempatan Ruangan:</strong> Pastikan <strong>NIM</strong>, <strong>Nama Lengkap</strong>, dan <strong>Nomor HP</strong> sesuai data resmi kampus agar bisa mencetak ID Card. Ruangan ditentukan otomatis dari <strong>digit terakhir NIM</strong> (0 = Gugus Utama, 1 = Gugus 1, dst) dan otomatis dialihkan jika kuota penuh.
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror"
                                id="phone" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror"
                                    id="password" name="password" placeholder="Minimal 6 karakter" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                                <input type="password" class="form-control" id="password_confirmation"
                                    name="password_confirmation" placeholder="Ulangi password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-2">Daftar</button>

                        <div class="text-center mt-3">
                            <small>Sudah punya akun? <a href="{{ route('login') }}">Login di sini</a></small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $('#faculty_id').on('change', function () {
            const facId = $(this).val();
            $('#study_program_id option').each(function () {
                const optFac = $(this).data('faculty');
                if (!optFac || !facId || String(optFac) === String(facId)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
            $('#study_program_id').val('');
        });
    </script>
@endpush
