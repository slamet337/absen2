@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0">Manajemen Ruangan &amp; Kelas</h6>
                    <small class="text-muted">Penempatan otomatis berdasarkan akhir NIM (<strong>0 = GU</strong>, <strong>1 = G1</strong>, dst) &amp; kuota tiap ruangan.</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('ruangan.redistribute') }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Distribusikan ulang semua mahasiswa berdasarkan digit terakhir NIM dan kuota ruangan?');">
                        @csrf
                        <button type="submit" class="btn btn-info btn-sm mb-0">
                            <i class="fa fa-random me-1"></i> Distribusikan Ulang (Akhir NIM)
                        </button>
                    </form>
                    <button type="button" class="btn btn-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalAddRoom">
                        <i class="fa fa-plus me-1"></i> Tambah Ruangan
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="roomsTable">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Ruangan</th>
                                <th>Lokasi / Gugus</th>
                                <th>Shift (A/B)</th>
                                <th>Tipe Dasar</th>
                                <th>Jadwal</th>
                                <th>Link Meeting</th>
                                <th>Kuota / Peserta</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rooms as $room)
                                <tr>
                                    <td class="font-weight-bold">{{ $room->code }}</td>
                                    <td>{{ $room->name }}</td>
                                    <td>
                                        <span class="badge bg-gradient-primary">{{ $room->location?->name ?? $room->gugus ?? '-' }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $sg = $room->resolvedShiftGroup();
                                            $rot = $room->rotationSchedule($activeActivity);
                                        @endphp
                                        @if ($sg)
                                            <span class="badge bg-gradient-{{ $sg === 'A' ? 'warning' : 'info' }}">Kode {{ $sg }}</span>
                                            <div class="text-xxs text-muted mt-1">
                                                {{ collect($rot)->map(fn ($r) => 'H' . $r['day'] . ': ' . strtoupper($r['mode']))->implode(' | ') }}
                                            </div>
                                        @else
                                            <span class="text-muted text-xs">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-gradient-{{ $room->type === 'online' ? 'info' : 'secondary' }}">
                                            {{ ucfirst($room->type) }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $room->schedule_date?->format('d-m-Y') ?? 'Fleksibel' }}<br>
                                        <small class="text-muted">
                                            {{ $room->attendance_start_time ? substr($room->attendance_start_time, 0, 5) : '--:--' }} -
                                            {{ $room->attendance_end_time ? substr($room->attendance_end_time, 0, 5) : '--:--' }}
                                        </small>
                                    </td>
                                    <td>
                                        @if ($room->meeting_link)
                                            <a href="{{ $room->meeting_link }}" target="_blank" class="text-primary text-xs">Buka Link</a>
                                        @else
                                            <span class="text-muted text-xs">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($room->capacity !== null)
                                            @php $isFull = $room->students_count >= $room->capacity; @endphp
                                            <span class="badge bg-gradient-{{ $isFull ? 'danger' : 'success' }}">
                                                {{ $room->students_count }} / {{ $room->capacity }}
                                            </span>
                                            @if ($isFull)
                                                <div class="text-xxs text-danger mt-1">Penuh (Auto-Overflow)</div>
                                            @endif
                                        @else
                                            <span class="font-weight-bold">{{ $room->students_count }}</span>
                                            <div class="text-xxs text-muted">Tanpa Batas</div>
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-outline-success btn-sm mb-0 btn-edit-room"
                                            data-bs-toggle="modal" data-bs-target="#modalEditRoom"
                                            data-action="{{ route('ruangan.update', $room) }}"
                                            data-activity="{{ $room->activity_id }}"
                                            data-location="{{ $room->location_id }}"
                                            data-code="{{ $room->code }}"
                                            data-name="{{ $room->name }}"
                                            data-gugus="{{ $room->gugus }}"
                                            data-shift="{{ $room->resolvedShiftGroup() }}"
                                            data-capacity="{{ $room->capacity }}"
                                            data-type="{{ $room->type }}"
                                            data-link="{{ $room->meeting_link }}"
                                            data-date="{{ $room->schedule_date?->format('Y-m-d') }}"
                                            data-start="{{ $room->attendance_start_time ? substr($room->attendance_start_time, 0, 5) : '' }}"
                                            data-end="{{ $room->attendance_end_time ? substr($room->attendance_end_time, 0, 5) : '' }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <form action="{{ route('ruangan.destroy', $room) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus ruangan {{ $room->code }}?');">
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

    <!-- Modal Add Room -->
    <div class="modal fade" id="modalAddRoom" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Ruangan / Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('ruangan.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kegiatan</label>
                                <select class="form-select" name="activity_id">
                                    <option value="">-- Pilih Kegiatan --</option>
                                    @foreach ($activities as $act)
                                        <option value="{{ $act->id }}" {{ $act->is_active ? 'selected' : '' }}>{{ $act->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kode Ruangan</label>
                                <input type="text" class="form-control" name="code" placeholder="Contoh: G1Z1A" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Ruangan</label>
                                <input type="text" class="form-control" name="name" placeholder="Gugus 1 - Zoom 1A" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Lokasi / Gugus</label>
                                <select class="form-select" name="location_id">
                                    <option value="">-- Pilih Lokasi --</option>
                                    @foreach ($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Kelompok Shift</label>
                                <select class="form-select" name="shift_group">
                                    <option value="">Otomatis (A/B)</option>
                                    <option value="A">Kode A (H1 Offline, H2 Online)</option>
                                    <option value="B">Kode B (H1 Online, H2 Offline)</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Tipe Dasar</label>
                                <select class="form-select" name="type" required>
                                    <option value="online">Online</option>
                                    <option value="offline">Offline</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Kuota Maksimal</label>
                                <input type="number" class="form-control" name="capacity" min="1" max="100000" placeholder="Kosong = bebas">
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Link Meeting / Zoom (opsional)</label>
                                <input type="url" class="form-control" name="meeting_link" placeholder="https://...">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Sesi</label>
                                <input type="date" class="form-control" name="schedule_date" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jam Mulai Presensi</label>
                                <input type="time" class="form-control" name="attendance_start_time" value="07:00">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jam Selesai Presensi</label>
                                <input type="time" class="form-control" name="attendance_end_time" value="17:00">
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

    <!-- Modal Edit Room -->
    <div class="modal fade" id="modalEditRoom" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Ruangan / Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editRoomForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kegiatan</label>
                                <select class="form-select" name="activity_id" id="ed_room_activity">
                                    <option value="">-- Pilih Kegiatan --</option>
                                    @foreach ($activities as $act)
                                        <option value="{{ $act->id }}">{{ $act->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kode Ruangan</label>
                                <input type="text" class="form-control" name="code" id="ed_room_code" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Ruangan</label>
                                <input type="text" class="form-control" name="name" id="ed_room_name" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Lokasi / Gugus</label>
                                <select class="form-select" name="location_id" id="ed_room_location">
                                    <option value="">-- Pilih Lokasi --</option>
                                    @foreach ($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Kelompok Shift</label>
                                <select class="form-select" name="shift_group" id="ed_room_shift">
                                    <option value="">Otomatis (A/B)</option>
                                    <option value="A">Kode A (H1 Offline, H2 Online)</option>
                                    <option value="B">Kode B (H1 Online, H2 Offline)</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Tipe Dasar</label>
                                <select class="form-select" name="type" id="ed_room_type" required>
                                    <option value="online">Online</option>
                                    <option value="offline">Offline</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Kuota Maksimal</label>
                                <input type="number" class="form-control" name="capacity" id="ed_room_capacity" min="1" max="100000" placeholder="Kosong = bebas">
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Link Meeting / Zoom</label>
                                <input type="url" class="form-control" name="meeting_link" id="ed_room_link">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Sesi</label>
                                <input type="date" class="form-control" name="schedule_date" id="ed_room_date">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jam Mulai Presensi</label>
                                <input type="time" class="form-control" name="attendance_start_time" id="ed_room_start">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jam Selesai Presensi</label>
                                <input type="time" class="form-control" name="attendance_end_time" id="ed_room_end">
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
            $('#roomsTable').DataTable();

            $('.btn-edit-room').on('click', function () {
                const btn = $(this);
                $('#editRoomForm').attr('action', btn.data('action'));
                $('#ed_room_activity').val(btn.data('activity'));
                $('#ed_room_location').val(btn.data('location'));
                $('#ed_room_code').val(btn.data('code'));
                $('#ed_room_name').val(btn.data('name'));
                $('#ed_room_shift').val(btn.data('shift'));
                $('#ed_room_capacity').val(btn.data('capacity') ?? '');
                $('#ed_room_type').val(btn.data('type'));
                $('#ed_room_link').val(btn.data('link'));
                $('#ed_room_date').val(btn.data('date'));
                $('#ed_room_start').val(btn.data('start'));
                $('#ed_room_end').val(btn.data('end'));
            });
        });
    </script>
@endpush
