@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Management User (Admin & Petugas)</h6>
                <button type="button" class="btn btn-outline-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modaladd">
                    <i class="fa fa-plus me-1"></i> Add User
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="user">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Ruangan Tugas</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $index => $value)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $value->name }}</td>
                                    <td class="font-weight-bold">{{ $value->username }}</td>
                                    <td>
                                        <span class="badge bg-gradient-{{ $value->isAdmin() ? 'primary' : 'info' }}">
                                            {{ $value->isAdmin() ? 'Administrator' : 'Petugas' }}
                                        </span>
                                    </td>
                                    <td>{{ $value->room?->code ?? '-' }}</td>
                                    <td>
                                        <form action="{{ route('users.toggle-status', $value) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-{{ $value->is_active ? 'primary' : 'danger' }} btn-sm mb-0">
                                                {{ $value->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-outline-success btn-sm mb-0"
                                            data-bs-toggle="modal" data-bs-target="#modaledit"
                                            onclick="updateuser({{ $value->id }})">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        @if ($value->id !== auth()->id())
                                            <form action="{{ route('users.destroy', $value) }}" method="POST" class="d-inline"
                                                onsubmit="return confirm('Hapus user {{ $value->username }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm mb-0">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal Tambah User -->
    <div class="modal fade" id="modaladd" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('users.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama User</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" value="{{ old('username') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" id="add_role" required>
                                <option value="admin">Administrator</option>
                                <option value="petugas">Petugas</option>
                            </select>
                        </div>
                        <div class="mb-3" id="add_room_group" style="display: none;">
                            <label class="form-label">Ruangan Tugas (Khusus Petugas)</label>
                            <select class="form-select" name="room_id">
                                <option value="">-- Pilih Ruangan --</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}">{{ $room->code }} - {{ $room->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control showpass" name="password" required minlength="6">
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input form-checkbox" id="showPassAdd">
                                <label class="form-check-label" for="showPassAdd">Tampilkan password</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit User -->
    <div class="modal fade" id="modaledit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editUserForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama User</label>
                            <input type="text" class="form-control" name="name" id="edname" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" id="edusername" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" id="edrole" required>
                                <option value="admin">Administrator</option>
                                <option value="petugas">Petugas</option>
                            </select>
                        </div>
                        <div class="mb-3" id="edit_room_group">
                            <label class="form-label">Ruangan Tugas (Khusus Petugas)</label>
                            <select class="form-select" name="room_id" id="edroom_id">
                                <option value="">-- Pilih Ruangan --</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}">{{ $room->code }} - {{ $room->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru (kosongkan jika tidak diubah)</label>
                            <input type="password" class="form-control showpass" name="password" id="edpassword" minlength="6">
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input form-checkbox" id="showPassEdit">
                                <label class="form-check-label" for="showPassEdit">Tampilkan password</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn bg-gradient-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            $('#user').DataTable();

            $('.form-checkbox').on('change', function () {
                $('.showpass').attr('type', $(this).is(':checked') ? 'text' : 'password');
            });

            $('#add_role').on('change', function () {
                $('#add_room_group').toggle($(this).val() === 'petugas');
            });

            $('#edrole').on('change', function () {
                $('#edit_room_group').toggle($(this).val() === 'petugas');
            });
        });

        function updateuser(id) {
            const baseUrl = "{{ url('management-user') }}";
            $.getJSON(baseUrl + '/' + id, function (data) {
                $('#editUserForm').attr('action', baseUrl + '/' + data.id);
                $('#edname').val(data.name);
                $('#edusername').val(data.username);
                $('#edrole').val(data.role).trigger('change');
                $('#edroom_id').val(data.room_id ?? '');
                $('#edpassword').val('');
            });
        }
    </script>
@endpush
