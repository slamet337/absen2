@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Manajemen Kegiatan Kemahasiswaan</h6>
                <button type="button" class="btn btn-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalAddActivity">
                    <i class="fa fa-plus me-1"></i> Tambah Kegiatan
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="activitiesTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kegiatan</th>
                                <th>Tanggal</th>
                                <th>Sesi Absen (Maks 4)</th>
                                <th>Ruangan</th>
                                <th>Surat Pernyataan</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activities as $index => $activity)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="font-weight-bold">{{ $activity->name }}</div>
                                        @if ($activity->location)
                                            <div class="text-xs text-primary"><i class="fa fa-map-marker-alt me-1"></i>{{ $activity->location }}</div>
                                        @endif
                                        <small class="text-muted">{{ Str::limit($activity->description, 60) }}</small>
                                    </td>
                                    <td>
                                        {{ $activity->start_date?->format('d-m-Y') ?? '-' }} s/d
                                        {{ $activity->end_date?->format('d-m-Y') ?? '-' }}
                                    </td>
                                    <td>
                                        <a href="{{ route('sesi-absen.index', ['activity_id' => $activity->id]) }}" class="badge bg-gradient-info">
                                            {{ $activity->sessions_count }} / {{ $activity->max_sessions }} Sesi
                                        </a>
                                    </td>
                                    <td>{{ $activity->rooms_count }}</td>
                                    <td>
                                        @if ($activity->requires_statement_pdf)
                                            <span class="badge bg-gradient-warning">Wajib PDF</span>
                                        @else
                                            <span class="badge bg-gradient-info">Tidak Wajib</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-gradient-{{ $activity->is_active ? 'success' : 'secondary' }}">
                                            {{ $activity->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-outline-success btn-sm mb-0 btn-edit-activity"
                                            data-bs-toggle="modal" data-bs-target="#modalEditActivity"
                                            data-action="{{ route('kegiatan.update', $activity) }}"
                                            data-name="{{ $activity->name }}"
                                            data-location="{{ $activity->location }}"
                                            data-description="{{ $activity->description }}"
                                            data-start="{{ $activity->start_date?->format('Y-m-d') }}"
                                            data-end="{{ $activity->end_date?->format('Y-m-d') }}"
                                            data-max-sessions="{{ $activity->max_sessions }}"
                                            data-requires-pdf="{{ $activity->requires_statement_pdf ? '1' : '0' }}"
                                            data-active="{{ $activity->is_active ? '1' : '0' }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <form action="{{ route('kegiatan.destroy', $activity) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus kegiatan {{ $activity->name }}?');">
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

    <!-- Modal Add -->
    <div class="modal fade" id="modalAddActivity" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kegiatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('kegiatan.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Kegiatan</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lokasi Utama Kegiatan</label>
                            <input type="text" class="form-control" name="location" placeholder="Contoh: Kampus Bumi Tadulako Tondo, Palu">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" name="end_date">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jumlah Sesi Absen (Maks 4)</label>
                            <select class="form-select" name="max_sessions" required>
                                <option value="1">1 Sesi</option>
                                <option value="2">2 Sesi</option>
                                <option value="3">3 Sesi</option>
                                <option value="4" selected>4 Sesi (Maksimal)</option>
                            </select>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="requires_statement_pdf" value="1" id="addRequiresPdf" checked>
                            <label class="form-check-label" for="addRequiresPdf">Wajibkan Upload Surat Pernyataan (.PDF)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addIsActive" checked>
                            <label class="form-check-label" for="addIsActive">Jadikan Kegiatan Aktif</label>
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

    <!-- Modal Edit -->
    <div class="modal fade" id="modalEditActivity" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Kegiatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editActivityForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Kegiatan</label>
                            <input type="text" class="form-control" name="name" id="ed_act_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lokasi Utama Kegiatan</label>
                            <input type="text" class="form-control" name="location" id="ed_act_location" placeholder="Contoh: Kampus Bumi Tadulako Tondo, Palu">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="description" id="ed_act_desc" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date" id="ed_act_start">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" name="end_date" id="ed_act_end">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jumlah Sesi Absen (Maks 4)</label>
                            <select class="form-select" name="max_sessions" id="ed_act_max_sessions" required>
                                <option value="1">1 Sesi</option>
                                <option value="2">2 Sesi</option>
                                <option value="3">3 Sesi</option>
                                <option value="4">4 Sesi (Maksimal)</option>
                            </select>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="requires_statement_pdf" value="1" id="ed_act_requires_pdf">
                            <label class="form-check-label" for="ed_act_requires_pdf">Wajibkan Upload Surat Pernyataan (.PDF)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="ed_act_active">
                            <label class="form-check-label" for="ed_act_active">Jadikan Kegiatan Aktif</label>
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
            $('#activitiesTable').DataTable();

            $('.btn-edit-activity').on('click', function () {
                const btn = $(this);
                $('#editActivityForm').attr('action', btn.data('action'));
                $('#ed_act_name').val(btn.data('name'));
                $('#ed_act_location').val(btn.data('location'));
                $('#ed_act_desc').val(btn.data('description'));
                $('#ed_act_start').val(btn.data('start'));
                $('#ed_act_end').val(btn.data('end'));
                $('#ed_act_max_sessions').val(btn.data('max-sessions'));
                $('#ed_act_requires_pdf').prop('checked', String(btn.data('requires-pdf')) === '1');
                $('#ed_act_active').prop('checked', String(btn.data('active')) === '1');
            });
        });
    </script>
@endpush
