@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0">Data Master Mahasiswa Resmi (Peserta Per Kegiatan)</h6>
                    <small class="text-muted">
                        Peserta kegiatan, pencocokan ID Card, absensi, laporan &amp; sertifikat mengikuti data master kegiatan terpilih.
                    </small>
                    <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                        <form method="GET" action="{{ route('master-students.index') }}" class="d-flex align-items-center gap-2">
                            <label class="text-xs text-muted mb-0 text-nowrap">Kegiatan:</label>
                            <select name="activity_id" class="form-select form-select-sm" style="min-width: 220px;" onchange="this.form.submit()">
                                @foreach ($activities as $act)
                                    <option value="{{ $act->id }}" {{ $selectedActivity?->id === $act->id ? 'selected' : '' }}>
                                        {{ $act->name }} {{ $act->is_active ? '(Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                        <span class="badge bg-gradient-primary">{{ $masters->count() }} Peserta Terdaftar</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('master-students.rematch-all') }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="activity_id" value="{{ $selectedActivity?->id }}">
                        <button type="submit" class="btn btn-info btn-sm mb-0">
                            <i class="fa fa-sync me-1"></i> Cocokkan Ulang Semua Mahasiswa
                        </button>
                    </form>
                    <button type="button" class="btn btn-warning btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalImportMaster">
                        <i class="fa fa-file-import me-1"></i> Import CSV / Excel
                    </button>
                    <form action="{{ route('master-students.destroy-all') }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Yakin ingin menghapus SELURUH data master pada kegiatan {{ $selectedActivity?->name ?? 'ini' }}?');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="activity_id" value="{{ $selectedActivity?->id }}">
                        <button type="submit" class="btn btn-danger btn-sm mb-0" {{ $masters->isEmpty() ? 'disabled' : '' }}>
                            <i class="fa fa-trash-alt me-1"></i> Hapus Keseluruhan
                        </button>
                    </form>
                    <button type="button" class="btn btn-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalAddMaster">
                        <i class="fa fa-plus me-1"></i> Tambah Data Master
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="masterStudentsTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama Resmi</th>
                                <th>Nomor HP Resmi</th>
                                <th>Program Studi</th>
                                <th>Ruangan Master</th>
                                <th>Status &amp; Ruangan Akun</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($masters as $index => $master)
                                @php $linkedStudent = $master->student; @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="font-weight-bold">{{ $master->nim }}</td>
                                    <td>{{ $master->name }}</td>
                                    <td>{{ $master->phone ?? '-' }}</td>
                                    <td>{{ $master->studyProgram?->name ?? '-' }}</td>
                                    <td>
                                        @if ($master->room)
                                            <span class="font-weight-bold">{{ $master->room->code }}</span>
                                            <div class="text-xxs text-muted">{{ $master->room->location?->name ?? $master->room->gugus ?? '-' }}</div>
                                        @else
                                            <span class="text-muted text-xs">Otomatis</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (! $linkedStudent)
                                            <span class="badge bg-gradient-secondary">Belum Daftar</span>
                                        @elseif ($linkedStudent->is_verified)
                                            <span class="badge bg-gradient-success">Cocok</span>
                                            <div class="text-xs mt-1">
                                                Ruangan Akun: <strong>{{ $linkedStudent->room?->code ?? '-' }}</strong>
                                                @if ($linkedStudent->room?->resolvedShiftGroup())
                                                    <span class="badge bg-gradient-primary text-xxs ms-1">Kode {{ $linkedStudent->room->resolvedShiftGroup() }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="badge bg-gradient-danger" title="{{ $linkedStudent->verification_notes }}">Tidak Cocok</span>
                                            <div class="text-xxs text-danger mt-1">{{ $linkedStudent->verification_notes }}</div>
                                            @if ($linkedStudent->room)
                                                <div class="text-xxs text-muted">Ruangan Akun: {{ $linkedStudent->room->code }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-outline-success btn-sm mb-0 btn-edit-master"
                                            data-bs-toggle="modal" data-bs-target="#modalEditMaster"
                                            data-action="{{ route('master-students.update', $master) }}"
                                            data-nim="{{ $master->nim }}"
                                            data-name="{{ $master->name }}"
                                            data-phone="{{ $master->phone }}"
                                            data-faculty="{{ $master->faculty_id }}"
                                            data-prodi="{{ $master->study_program_id }}"
                                            data-room="{{ $master->room_id }}"
                                            data-date="{{ $master->scheduled_date?->format('Y-m-d') }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <form action="{{ route('master-students.destroy', $master) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus data master {{ $master->nim }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm mb-0">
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

    <!-- Modal Import Data Master -->
    <div class="modal fade" id="modalImportMaster" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-file-import me-1 text-warning"></i> Import Data Master Mahasiswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('master-students.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="activity_id" value="{{ $selectedActivity?->id }}">
                    <div class="modal-body">
                        <div class="alert alert-info text-white text-xs py-2 mb-3">
                            Data akan diimpor ke kegiatan: <strong>{{ $selectedActivity?->name ?? '-' }}</strong>
                        </div>
                        <div class="alert alert-light text-xs mb-3">
                            <strong>Ketentuan File Import:</strong>
                            <ul class="mb-1 ps-3">
                                <li>Format didukung: <strong>CSV (UTF-8)</strong> / <strong>TXT</strong> (koma, titik koma <code>;</code>, atau tab) &mdash; dari Excel pilih <em>Save As &rarr; CSV UTF-8 (*.csv)</em>.</li>
                                <li>Header wajib: <code>nim</code>, <code>nama</code>. Header opsional: <code>no_hp</code>, <code>fakultas</code>, <code>prodi</code>, <code>ruangan</code>, <code>tanggal_sesi</code>.</li>
                                <li>Jika kolom <code>ruangan</code> dikosongkan, sistem otomatis menempatkan ruangan sesuai <strong>digit terakhir NIM &amp; kuota</strong> saat dicocokkan.</li>
                                <li>Setelah import selesai, akun mahasiswa yang NIM-nya sudah terdaftar akan <strong>otomatis dicocokkan &amp; ruangan langsung tersinkron</strong>.</li>
                            </ul>
                            <a href="{{ route('master-students.template') }}" class="btn btn-outline-primary btn-xs mb-0 mt-1">
                                <i class="fa fa-download me-1"></i> Download Template CSV
                            </a>
                        </div>

                        <div class="mb-3">
                            <label for="import_file" class="form-label">Pilih File CSV Data Master</label>
                            <input type="file" class="form-control" id="import_file" name="file" accept=".csv,.txt,.xlsx,.xls" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-warning">
                            <i class="fa fa-upload me-1"></i> Mulai Import &amp; Cocokkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Master -->
    <div class="modal fade" id="modalAddMaster" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Data Master Mahasiswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('master-students.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="activity_id" value="{{ $selectedActivity?->id }}">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">NIM</label>
                                <input type="text" class="form-control" name="nim" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nama Lengkap Resmi</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nomor HP Resmi</label>
                                <input type="text" class="form-control" name="phone" required>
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
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ruangan Penempatan</label>
                                <select class="form-select" name="room_id">
                                    <option value="">-- Pilih Ruangan --</option>
                                    @foreach ($rooms as $room)
                                        <option value="{{ $room->id }}">{{ $room->code }} ({{ $room->gugus }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Sesi</label>
                                <input type="date" class="form-control" name="scheduled_date" value="{{ now()->toDateString() }}">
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

    <!-- Modal Edit Master -->
    <div class="modal fade" id="modalEditMaster" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Data Master Mahasiswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editMasterForm" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="activity_id" value="{{ $selectedActivity?->id }}">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">NIM</label>
                                <input type="text" class="form-control" name="nim" id="ed_m_nim" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nama Lengkap Resmi</label>
                                <input type="text" class="form-control" name="name" id="ed_m_name" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nomor HP Resmi</label>
                                <input type="text" class="form-control" name="phone" id="ed_m_phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fakultas</label>
                                <select class="form-select" name="faculty_id" id="ed_m_faculty">
                                    <option value="">-- Pilih Fakultas --</option>
                                    @foreach ($faculties as $fac)
                                        <option value="{{ $fac->id }}">{{ $fac->code }} - {{ $fac->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Studi</label>
                                <select class="form-select" name="study_program_id" id="ed_m_prodi">
                                    <option value="">-- Pilih Prodi --</option>
                                    @foreach ($prodi as $sp)
                                        <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ruangan Penempatan</label>
                                <select class="form-select" name="room_id" id="ed_m_room">
                                    <option value="">-- Pilih Ruangan --</option>
                                    @foreach ($rooms as $room)
                                        <option value="{{ $room->id }}">{{ $room->code }} ({{ $room->gugus }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Sesi</label>
                                <input type="date" class="form-control" name="scheduled_date" id="ed_m_date">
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
            $('#masterStudentsTable').DataTable();

            $('.btn-edit-master').on('click', function () {
                const btn = $(this);
                $('#editMasterForm').attr('action', btn.data('action'));
                $('#ed_m_nim').val(btn.data('nim'));
                $('#ed_m_name').val(btn.data('name'));
                $('#ed_m_phone').val(btn.data('phone'));
                $('#ed_m_faculty').val(btn.data('faculty'));
                $('#ed_m_prodi').val(btn.data('prodi'));
                $('#ed_m_room').val(btn.data('room'));
                $('#ed_m_date').val(btn.data('date'));
            });
        });
    </script>
@endpush
