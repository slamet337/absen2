@extends('layouts.app')

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h4 class="card-title mb-0">Profil Mahasiswa</h4>
                @if ($student->is_verified)
                    <span class="badge bg-gradient-success px-3 py-2">
                        <i class="fa fa-check-circle me-1"></i> Data Cocok &amp; Terverifikasi
                    </span>
                @else
                    <span class="badge bg-gradient-danger px-3 py-2">
                        <i class="fa fa-exclamation-triangle me-1"></i> Data Belum Cocok (ID Card Terkunci)
                    </span>
                @endif
            </div>

            @if (! $student->is_verified)
                <div class="alert alert-danger text-white" role="alert">
                    <strong>Data Belum Cocok dengan Data Master!</strong><br>
                    {{ $student->verification_notes ?? 'NIM, Nama, atau Nomor HP Anda belum sesuai dengan data master resmi.' }}<br>
                    <small>Anda <strong>tidak dapat mencetak ID Card</strong> sebelum data NIM, Nama, dan Nomor HP cocok dengan data master resmi.</small>
                </div>
            @endif

            <div class="row mb-2">
                <div class="col-md-3 font-weight-bold">Nama</div>
                <div class="col-md-9">: {{ $student->name }}</div>
            </div>
            <div class="row mb-2">
                <div class="col-md-3 font-weight-bold">NIM</div>
                <div class="col-md-9">: {{ $student->nim }}</div>
            </div>
            <div class="row mb-2">
                <div class="col-md-3 font-weight-bold">Program Studi</div>
                <div class="col-md-9">: {{ $student->studyProgram?->name ?? '-' }}</div>
            </div>
            <div class="row mb-2">
                <div class="col-md-3 font-weight-bold">Fakultas</div>
                <div class="col-md-9">: {{ $student->faculty?->name ?? 'Tidak Diketahui' }}</div>
            </div>
            <div class="row mb-2">
                <div class="col-md-3 font-weight-bold">Ruangan / Gugus</div>
                <div class="col-md-9">
                    : {{ $student->room ? $student->room->code . ' (' . ($student->room->location?->name ?? $student->room->gugus) . ')' : 'Belum Ditentukan' }}
                    @if ($isPsdkuOnlineOnly)
                        <span class="badge bg-gradient-info ms-1">Khusus Online (PSDKU)</span>
                    @elseif ($shiftGroup)
                        <span class="badge bg-gradient-primary ms-1">Kode {{ $shiftGroup }}</span>
                    @endif
                </div>
            </div>
            @if (! empty($rotationSchedule))
                <div class="row mb-2">
                    <div class="col-md-3 font-weight-bold">Jadwal Rotasi</div>
                    <div class="col-md-9 d-flex flex-wrap gap-2">
                        @foreach ($rotationSchedule as $day)
                            <span class="badge bg-gradient-{{ $day['mode'] === 'offline' ? 'warning' : 'info' }}">
                                Hari {{ $day['day'] }} ({{ $day['date']->format('d/m') }}): {{ strtoupper($day['mode']) }}
                                {{ $day['is_today'] ? '• HARI INI' : '' }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="row mb-2">
                <div class="col-md-3 font-weight-bold">No. HP</div>
                <div class="col-md-9">: {{ $student->phone ?? '-' }}</div>
            </div>

            @if (! $student->is_verified)
                <hr class="horizontal dark my-4">
                <h5>Perbaiki & Cocokkan Ulang Data</h5>
                <p class="text-sm text-muted">Jika ada salah ketik pada Nama atau Nomor HP saat mendaftar, perbaiki di bawah ini lalu klik cocokkan ulang.</p>
                <form action="{{ route('mahasiswa.profil.update') }}" method="POST" class="mb-3">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_name" class="form-label">Nama Lengkap (sesuai data resmi)</label>
                            <input type="text" name="name" id="edit_name" class="form-control" value="{{ old('name', $student->name) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_phone" class="form-label">Nomor HP (sesuai data resmi)</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control" value="{{ old('phone', $student->phone) }}" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm">
                        <i class="fa fa-sync me-1"></i> Simpan & Cocokkan Ulang Data
                    </button>
                </form>
            @endif

            <hr class="horizontal dark my-4">

            @if ($requiresStatementPdf && ! $student->statement_pdf_path)
                <h5>Upload Surat Pernyataan &amp; Foto</h5>
                <p class="text-sm text-muted">
                    Kegiatan <strong>{{ $activeActivity?->name ?? 'aktif' }}</strong> mewajibkan upload surat pernyataan (.PDF) untuk melengkapi berkas peserta.
                </p>
                <form action="{{ route('mahasiswa.upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="file_pdf" class="form-label">Surat Pernyataan (.PDF, maks 5MB) <span class="text-danger">*</span></label>
                            <input type="file" name="file_pdf" id="file_pdf" accept=".pdf,application/pdf" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="file_gambar" class="form-label">Foto Profil (JPG/PNG, opsional, maks 2MB)</label>
                            <input type="file" name="file_gambar" id="file_gambar" accept="image/*" class="form-control">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-2">
                        <i class="fa fa-upload me-1"></i> Upload Berkas
                    </button>
                </form>
            @else
                @if ($requiresStatementPdf && $student->statement_pdf_path)
                    <div class="alert alert-success text-white">
                        Surat pernyataan telah terupload.
                    </div>
                @elseif (! $requiresStatementPdf)
                    <div class="alert alert-info text-white">
                        Kegiatan <strong>{{ $activeActivity?->name ?? 'aktif' }}</strong> <strong>tidak mewajibkan</strong> upload surat pernyataan. Anda dapat langsung mencetak ID Card (bila data sudah terverifikasi).
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2 mb-3">
                    @if ($student->canPrintIdCard())
                        <a href="{{ route('mahasiswa.idcard.nim', $student->nim) }}" class="btn btn-primary mb-0" target="_blank">
                            <i class="fa fa-id-card me-1"></i> Cetak ID Card
                        </a>
                    @else
                        <button type="button" class="btn btn-secondary mb-0" disabled title="Data NIM, Nama, dan No. HP belum cocok dengan data master">
                            <i class="fa fa-lock me-1"></i> ID Card Terkunci (Data Belum Cocok)
                        </button>
                    @endif

                    @if ($link)
                        <a href="{{ $link }}" target="_blank" class="btn btn-secondary mb-0" rel="noopener noreferrer">
                            <i class="fa fa-video me-1"></i> Buka Link Kelas / Zoom
                        </a>
                    @else
                        <span class="btn btn-outline-danger disabled mb-0">Link kelas belum tersedia</span>
                    @endif

                    @if ($student->statement_pdf_path)
                        <a href="{{ Storage::url($student->statement_pdf_path) }}" target="_blank" class="btn btn-info mb-0">
                            <i class="fa fa-file-pdf me-1"></i> Lihat PDF Terupload
                        </a>
                    @endif
                </div>

                @if (! $requiresStatementPdf)
                    <hr class="horizontal dark my-3">
                    <h6>Upload Foto Profil (Opsional)</h6>
                    <form action="{{ route('mahasiswa.upload') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row align-items-end">
                            <div class="col-md-6 mb-2">
                                <label for="file_gambar" class="form-label">Foto Profil (JPG/PNG, maks 2MB)</label>
                                <input type="file" name="file_gambar" id="file_gambar" accept="image/*" class="form-control">
                            </div>
                            <div class="col-md-6 mb-2">
                                <button type="submit" class="btn btn-outline-primary mb-0">
                                    <i class="fa fa-upload me-1"></i> Upload Foto
                                </button>
                            </div>
                        </div>
                    </form>
                @endif
            @endif

            @if ($student->photo_path)
                <div class="mt-4">
                    <h6>Foto Saat Ini:</h6>
                    <img src="{{ Storage::url($student->photo_path) }}" alt="Foto Mahasiswa" width="180" class="img-thumbnail">
                </div>
            @endif
        </div>
    </div>
@endsection
