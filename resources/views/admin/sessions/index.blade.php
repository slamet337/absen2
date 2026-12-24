@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0">Pengaturan Sesi Absen (Maksimal 4 Sesi per Kegiatan)</h6>
                    @if ($selectedActivity)
                        <small class="text-muted">
                            Kegiatan: <strong>{{ $selectedActivity->name }}</strong> —
                            Batas dikonfigurasi: <strong>{{ $sessions->count() }} / {{ $selectedActivity->max_sessions }} sesi</strong>
                        </small>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <form method="GET" action="{{ route('sesi-absen.index') }}" class="d-flex gap-2">
                        <select name="activity_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($activities as $act)
                                <option value="{{ $act->id }}" {{ $selectedActivity?->id === $act->id ? 'selected' : '' }}>
                                    {{ $act->name }} {{ $act->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                    @if ($selectedActivity && $sessions->count() < min($selectedActivity->max_sessions, 4))
                        <button type="button" class="btn btn-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalAddSession">
                            <i class="fa fa-plus me-1"></i> Tambah Sesi
                        </button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="sessionsTable">
                        <thead>
                            <tr>
                                <th>Sesi Ke-</th>
                                <th>Nama Sesi</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Total Hadir</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sessions as $session)
                                <tr>
                                    <td class="font-weight-bold">Sesi {{ $session->session_number }}</td>
                                    <td>{{ $session->name }}</td>
                                    <td>{{ $session->session_date?->format('d-m-Y') ?? 'Fleksibel' }}</td>
                                    <td>
                                        {{ $session->start_time ? substr($session->start_time, 0, 5) : '--:--' }} -
                                        {{ $session->end_time ? substr($session->end_time, 0, 5) : '--:--' }}
                                    </td>
                                    <td>{{ $session->attendances_count }}</td>
                                    <td>
                                        <form action="{{ route('sesi-absen.toggle', $session) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm mb-0 btn-outline-{{ $session->is_open ? 'success' : 'secondary' }}">
                                                {{ $session->is_open ? 'Dibuka' : 'Ditutup' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-outline-success btn-sm mb-0 btn-edit-session"
                                            data-bs-toggle="modal" data-bs-target="#modalEditSession"
                                            data-action="{{ route('sesi-absen.update', $session) }}"
                                            data-number="{{ $session->session_number }}"
                                            data-name="{{ $session->name }}"
                                            data-date="{{ $session->session_date?->format('Y-m-d') }}"
                                            data-start="{{ $session->start_time ? substr($session->start_time, 0, 5) : '' }}"
                                            data-end="{{ $session->end_time ? substr($session->end_time, 0, 5) : '' }}"
                                            data-open="{{ $session->is_open ? '1' : '0' }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <form action="{{ route('sesi-absen.destroy', $session) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus Sesi {{ $session->session_number }}?');">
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

    @if ($selectedActivity)
        <!-- Modal Add Session -->
        <div class="modal fade" id="modalAddSession" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Sesi Absen</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('sesi-absen.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="activity_id" value="{{ $selectedActivity->id }}">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Nomor Sesi (1 - {{ min($selectedActivity->max_sessions, 4) }})</label>
                                <select class="form-select" name="session_number" required>
                                    @for ($i = 1; $i <= min($selectedActivity->max_sessions, 4); $i++)
                                        @if (! $sessions->contains('session_number', $i))
                                            <option value="{{ $i }}">Sesi {{ $i }}</option>
                                        @endif
                                    @endfor
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nama Sesi</label>
                                <input type="text" class="form-control" name="name" placeholder="Contoh: Sesi 2 - Materi Pagi" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tanggal Sesi</label>
                                <input type="date" class="form-control" name="session_date" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Jam Mulai</label>
                                    <input type="time" class="form-control" name="start_time" value="07:00">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Jam Selesai</label>
                                    <input type="time" class="form-control" name="end_time" value="17:00">
                                </div>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_open" value="1" id="addSessionOpen" checked>
                                <label class="form-check-label" for="addSessionOpen">Buka Sesi Sekarang</label>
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
    @endif

    <!-- Modal Edit Session -->
    <div class="modal fade" id="modalEditSession" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Sesi <span id="ed_sess_num"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editSessionForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Sesi</label>
                            <input type="text" class="form-control" name="name" id="ed_sess_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Sesi</label>
                            <input type="date" class="form-control" name="session_date" id="ed_sess_date">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jam Mulai</label>
                                <input type="time" class="form-control" name="start_time" id="ed_sess_start">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jam Selesai</label>
                                <input type="time" class="form-control" name="end_time" id="ed_sess_end">
                            </div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_open" value="1" id="ed_sess_open">
                            <label class="form-check-label" for="ed_sess_open">Buka Sesi</label>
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
            $('.btn-edit-session').on('click', function () {
                const btn = $(this);
                $('#editSessionForm').attr('action', btn.data('action'));
                $('#ed_sess_num').text(btn.data('number'));
                $('#ed_sess_name').val(btn.data('name'));
                $('#ed_sess_date').val(btn.data('date'));
                $('#ed_sess_start').val(btn.data('start'));
                $('#ed_sess_end').val(btn.data('end'));
                $('#ed_sess_open').prop('checked', String(btn.data('open')) === '1');
            });
        });
    </script>
@endpush
