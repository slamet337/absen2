@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="mb-0">Data Mahasiswa</h6>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-success btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalAddStudent">
                        <i class="fa fa-plus me-1"></i> Tambah Mahasiswa
                    </button>
                    <button type="button" class="btn btn-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalDownloadAll">
                        <i class="fa fa-id-card me-1"></i> Download ID Card per Prodi
                    </button>
                    <form action="{{ route('mahasiswa.reset-passwords') }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Reset semua password mahasiswa menjadi 4 digit terakhir nomor HP?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-warning btn-sm mb-0">
                            <i class="fa fa-key me-1"></i> Reset Password (No. HP)
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="mahasiswa">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama</th>
                                <th>No. HP</th>
                                <th>Program Studi</th>
                                <th>Ruangan</th>
                                <th>Verifikasi Data</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mhs as $index => $value)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="font-weight-bold">{{ $value->nim }}</td>
                                    <td>{{ $value->name }}</td>
                                    <td>{{ $value->phone ?? '-' }}</td>
                                    <td>{{ $value->studyProgram?->name ?? '-' }}</td>
                                    <td>{{ $value->room?->code ?? '-' }}</td>
                                    <td>
                                        @if ($value->is_verified)
                                            <span class="badge bg-gradient-success">Cocok</span>
                                        @elseif ($value->verification_status === 'mismatch')
                                            <span class="badge bg-gradient-danger" title="{{ $value->verification_notes }}">Tidak Cocok</span>
                                            <div class="text-xxs text-danger">{{ $value->verification_notes }}</div>
                                        @else
                                            <span class="badge bg-gradient-secondary" title="{{ $value->verification_notes }}">Tidak di Master</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($value->canPrintIdCard())
                                            <a href="{{ route('mahasiswa.idcard.nim', $value->nim) }}" target="_blank"
                                                class="btn btn-primary btn-sm mb-0" title="Cetak ID Card">
                                                <i class="fa fa-download"></i>
                                            </a>
                                        @else
                                            <button type="button" class="btn btn-secondary btn-sm mb-0" disabled title="Data belum cocok dengan Data Master">
                                                <i class="fa fa-lock"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('mahasiswa.rematch', $value) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-info btn-sm mb-0" title="Cocokkan Ulang dengan Data Master">
                                                <i class="fa fa-sync"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-success btn-sm mb-0 btn-edit-student"
                                            data-bs-toggle="modal" data-bs-target="#modalEditStudent"
                                            data-action="{{ route('mahasiswa.update', $value) }}"
                                            data-nim="{{ $value->nim }}"
                                            data-name="{{ $value->name }}"
                                            data-faculty="{{ $value->faculty_id }}"
                                            data-prodi="{{ $value->study_program_id }}"
                                            data-room="{{ $value->room_id }}"
                                            data-phone="{{ $value->phone }}"
                                            data-date="{{ $value->scheduled_date?->format('Y-m-d') }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <form action="{{ route('mahasiswa.destroy', $value) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus mahasiswa {{ $value->nim }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm mb-0" title="Hapus">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal Download All per Prodi -->
    <div class="modal fade" id="modalDownloadAll" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Download ID Card per Program Studi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('mahasiswa.idcard.prodi') }}" method="POST" target="_blank">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="study_program_id">Program Studi</label>
                            <select class="form-select" id="study_program_id" name="study_program_id" required>
                                <option value="">-- Pilih Program Studi --</option>
                                @foreach ($prodi as $value)
                                    <option value="{{ $value->id }}">{{ $value->name }} ({{ $value->faculty?->code }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-primary">Cetak ID Card</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Mahasiswa -->
    <div class="modal fade" id="modalAddStudent" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Mahasiswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('mahasiswa.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">NIM</label>
                                <input type="text" class="form-control" name="nim" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fakultas</label>
                                <select class="form-select" name="faculty_id">
                                    <option value="">-- Pilih Fakultas --</option>
                                    @foreach ($faculties as $fac)
                                        <option value="{{ $fac->id }}">{{ $fac->code }} - {{ $fac->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Studi</label>
                                <select class="form-select" name="study_program_id">
                                    <option value="">-- Pilih Prodi --</option>
                                    @foreach ($prodi as $sp)
                                        <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Ruangan <small class="text-muted">(kosong = otomatis akhir NIM)</small></label>
                                <select class="form-select" name="room_id">
                                    <option value="">-- Otomatis (Akhiran NIM &amp; Kuota) --</option>
                                    @foreach ($rooms as $room)
                                        <option value="{{ $room->id }}">{{ $room->code }} ({{ $room->gugus }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">No. HP</label>
                                <input type="text" class="form-control" name="phone">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Sesi</label>
                                <input type="date" class="form-control" name="scheduled_date" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required minlength="6">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Mahasiswa -->
    <div class="modal fade" id="modalEditStudent" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Mahasiswa (<span id="editNimLabel"></span>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editStudentForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="name" id="edit_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fakultas</label>
                                <select class="form-select" name="faculty_id" id="edit_faculty_id">
                                    <option value="">-- Pilih Fakultas --</option>
                                    @foreach ($faculties as $fac)
                                        <option value="{{ $fac->id }}">{{ $fac->code }} - {{ $fac->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Studi</label>
                                <select class="form-select" name="study_program_id" id="edit_study_program_id">
                                    <option value="">-- Pilih Prodi --</option>
                                    @foreach ($prodi as $sp)
                                        <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Ruangan</label>
                                <select class="form-select" name="room_id" id="edit_room_id">
                                    <option value="">-- Pilih Ruangan --</option>
                                    @foreach ($rooms as $room)
                                        <option value="{{ $room->id }}">{{ $room->code }} ({{ $room->gugus }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">No. HP</label>
                                <input type="text" class="form-control" name="phone" id="edit_phone">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Sesi</label>
                                <input type="date" class="form-control" name="scheduled_date" id="edit_scheduled_date">
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Password Baru (opsional, kosongkan jika tidak diubah)</label>
                                <input type="password" class="form-control" name="password" minlength="6">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            $('#mahasiswa').DataTable();

            $('.btn-edit-student').on('click', function () {
                const btn = $(this);
                $('#editStudentForm').attr('action', btn.data('action'));
                $('#editNimLabel').text(btn.data('nim'));
                $('#edit_name').val(btn.data('name'));
                $('#edit_faculty_id').val(btn.data('faculty'));
                $('#edit_study_program_id').val(btn.data('prodi'));
                $('#edit_room_id').val(btn.data('room'));
                $('#edit_phone').val(btn.data('phone'));
                $('#edit_scheduled_date').val(btn.data('date'));
            });
        });
    </script>
@endpush
