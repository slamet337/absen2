@extends('layouts.app')

@section('content')
    <section class="section">
        <!-- Header & Tombol Aksi Export / Cetak -->
        <div class="card mb-4">
            <div class="card-header pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0"><i class="fa fa-chart-bar text-primary me-1"></i> Laporan &amp; Rekap Absensi</h6>
                    <small class="text-muted">
                        Kegiatan: <strong>{{ $selectedActivity?->name ?? 'Belum ada' }}</strong>
                        ({{ $maxSessions }} Sesi)
                        @if ($isPetugas)
                            &bull; <span class="badge bg-gradient-info">Ruangan: {{ auth()->user()->room?->code ?? '-' }}</span>
                        @endif
                    </small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('laporan.export-csv', request()->query()) }}" class="btn btn-success btn-sm mb-0">
                        <i class="fa fa-file-csv me-1"></i> Export CSV / Excel
                    </a>
                    <a href="{{ route('laporan.print', request()->query()) }}" target="_blank" class="btn btn-dark btn-sm mb-0">
                        <i class="fa fa-print me-1"></i> Cetak / PDF
                    </a>
                </div>
            </div>

            <!-- Form Filter -->
            <div class="card-body pt-2">
                <form action="{{ route('laporan.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1">Kegiatan</label>
                        <select name="activity_id" class="form-select form-select-sm">
                            @foreach ($activities as $act)
                                <option value="{{ $act->id }}" {{ (int) ($filters['activity_id'] ?? 0) === $act->id ? 'selected' : '' }}>
                                    {{ $act->name }} {{ $act->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if (! $isPetugas)
                        <div class="col-md-2">
                            <label class="form-label text-xs mb-1">Lokasi / Gugus</label>
                            <select name="location_id" class="form-select form-select-sm">
                                <option value="">Semua Lokasi</option>
                                @foreach ($locations as $loc)
                                    <option value="{{ $loc->id }}" {{ (int) ($filters['location_id'] ?? 0) === $loc->id ? 'selected' : '' }}>
                                        {{ $loc->code }} - {{ $loc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-xs mb-1">Ruangan</label>
                            <select name="room_id" class="form-select form-select-sm">
                                <option value="">Semua Ruangan</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" {{ (int) ($filters['room_id'] ?? 0) === $room->id ? 'selected' : '' }}>
                                        {{ $room->code }} - {{ $room->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-xs mb-1">Fakultas</label>
                            <select name="faculty_id" class="form-select form-select-sm">
                                <option value="">Semua Fakultas</option>
                                @foreach ($faculties as $fac)
                                    <option value="{{ $fac->id }}" {{ (int) ($filters['faculty_id'] ?? 0) === $fac->id ? 'selected' : '' }}>
                                        {{ $fac->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-xs mb-1">Program Studi</label>
                            <select name="study_program_id" class="form-select form-select-sm">
                                <option value="">Semua Prodi</option>
                                @foreach ($studyPrograms as $prodi)
                                    <option value="{{ $prodi->id }}" {{ (int) ($filters['study_program_id'] ?? 0) === $prodi->id ? 'selected' : '' }}>
                                        {{ $prodi->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="semua" {{ $filters['status'] === 'semua' ? 'selected' : '' }}>Semua Status</option>
                            <option value="lengkap" {{ $filters['status'] === 'lengkap' ? 'selected' : '' }}>Hadir Lengkap (Sertifikat)</option>
                            <option value="belum_lengkap" {{ $filters['status'] === 'belum_lengkap' ? 'selected' : '' }}>Belum Lengkap</option>
                            <option value="belum_absen" {{ $filters['status'] === 'belum_absen' ? 'selected' : '' }}>Belum Absen</option>
                            <option value="hadir" {{ $filters['status'] === 'hadir' ? 'selected' : '' }}>Ada Hadir</option>
                            <option value="izin" {{ $filters['status'] === 'izin' ? 'selected' : '' }}>Ada Izin</option>
                            <option value="sakit" {{ $filters['status'] === 'sakit' ? 'selected' : '' }}>Ada Sakit</option>
                            <option value="alpha" {{ $filters['status'] === 'alpha' ? 'selected' : '' }}>Ada Alpha</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Tanggal Absen</label>
                        <input type="date" name="date" class="form-control form-control-sm" value="{{ $filters['date'] }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1">Cari NIM / Nama</label>
                        <input type="text" name="q" class="form-control form-control-sm" placeholder="Ketik NIM atau nama..." value="{{ $filters['q'] }}">
                    </div>

                    <div class="col-md-auto d-flex gap-1">
                        <button type="submit" class="btn btn-primary btn-sm mb-0">
                            <i class="fa fa-filter me-1"></i> Terapkan
                        </button>
                        <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary btn-sm mb-0">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- KPI Ringkasan -->
        <div class="row mb-4">
            <div class="col-xl-3 col-sm-6 mb-xl-0 mb-3">
                <div class="card">
                    <div class="card-body p-3">
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-muted">Total Peserta</p>
                        <h3 class="font-weight-bolder mb-0">{{ $kpi['total_students'] }}</h3>
                        <small class="text-muted text-xs">Sesuai filter aktif</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-xl-0 mb-3">
                <div class="card">
                    <div class="card-body p-3">
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-muted">Hadir Lengkap</p>
                        <h3 class="font-weight-bolder text-success mb-0">{{ $kpi['complete_count'] }}</h3>
                        <small class="text-muted text-xs">Berhak sertifikat ({{ $maxSessions }}/{{ $maxSessions }} sesi)</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-xl-0 mb-3">
                <div class="card">
                    <div class="card-body p-3">
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-muted">Izin / Sakit</p>
                        <h3 class="font-weight-bolder text-warning mb-0">{{ $kpi['izin_sakit_count'] }}</h3>
                        <small class="text-muted text-xs">Izin: {{ $kpi['izin_count'] }} &bull; Sakit: {{ $kpi['sakit_count'] }}</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card">
                    <div class="card-body p-3">
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-muted">Rata-rata Kehadiran</p>
                        <h3 class="font-weight-bolder text-primary mb-0">{{ number_format($kpi['average_percent'], 1) }}%</h3>
                        <small class="text-muted text-xs">Belum lengkap: {{ $kpi['not_complete_count'] }} mhs</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs Laporan -->
        <div class="card">
            <div class="card-header pb-0">
                <ul class="nav nav-tabs card-header-tabs" id="reportTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-mahasiswa" data-bs-toggle="tab" data-bs-target="#pane-mahasiswa" type="button" role="tab">
                            <i class="fa fa-users me-1"></i> Per Mahasiswa ({{ $studentRows->count() }})
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-sesi" data-bs-toggle="tab" data-bs-target="#pane-sesi" type="button" role="tab">
                            <i class="fa fa-clock me-1"></i> Per Sesi ({{ count($sessionSummaries) }})
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-ruangan" data-bs-toggle="tab" data-bs-target="#pane-ruangan" type="button" role="tab">
                            <i class="fa fa-building me-1"></i> Per Ruangan / Gugus ({{ $roomSummaries->count() }})
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content">
                    <!-- Tab 1: Rekap Per Mahasiswa -->
                    <div class="tab-pane fade show active" id="pane-mahasiswa" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-items-center mb-0" id="reportStudentTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>NIM</th>
                                        <th>Nama Mahasiswa</th>
                                        <th>Prodi / Fakultas</th>
                                        <th>Ruangan</th>
                                        <th>Mode</th>
                                        @for ($s = 1; $s <= $maxSessions; $s++)
                                            <th class="text-center">Sesi {{ $s }}</th>
                                        @endfor
                                        <th class="text-center">Hadir</th>
                                        <th>Status Akhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($studentRows as $idx => $row)
                                        @php $student = $row['student']; @endphp
                                        <tr>
                                            <td class="text-xs">{{ $idx + 1 }}</td>
                                            <td class="text-xs font-weight-bold">{{ $student->nim }}</td>
                                            <td class="text-sm">{{ $student->name }}</td>
                                            <td class="text-xs">
                                                <div>{{ $student->studyProgram?->name ?? '-' }}</div>
                                                <small class="text-muted">{{ $student->faculty?->name ?? '-' }}</small>
                                            </td>
                                            <td class="text-xs">
                                                <div class="font-weight-bold">{{ $student->room?->code ?? '-' }}</div>
                                                <small class="text-muted">{{ $student->room?->location?->name ?? $student->room?->gugus ?? '-' }}</small>
                                            </td>
                                            <td class="text-xs">
                                                <span class="badge bg-gradient-{{ str_contains($row['group_label'], 'Online') ? 'info' : 'secondary' }} text-xxs">
                                                    {{ $row['group_label'] }}
                                                </span>
                                            </td>
                                            @for ($s = 1; $s <= $maxSessions; $s++)
                                                @php $att = $row['sessions'][$s] ?? null; @endphp
                                                <td class="text-center text-xs">
                                                    @if ($att)
                                                        @php
                                                            $badge = match ($att->status) {
                                                                'hadir' => 'success',
                                                                'izin' => 'info',
                                                                'sakit' => 'warning',
                                                                default => 'danger',
                                                            };
                                                        @endphp
                                                        <span class="badge bg-gradient-{{ $badge }} text-xxs">{{ strtoupper($att->status) }}</span>
                                                        @if ($att->registered_at)
                                                            <div class="text-xxs text-muted">{{ $att->registered_at->format('d/m H:i') }}</div>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            @endfor
                                            <td class="text-center text-xs font-weight-bold">
                                                {{ $row['hadir_count'] }}/{{ $maxSessions }}
                                                <div class="text-xxs text-muted">{{ number_format($row['attendance_percent'], 0) }}%</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-gradient-{{ $row['final_status_badge'] }} text-xxs">
                                                    {{ $row['final_status_label'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 2: Rekap Per Sesi -->
                    <div class="tab-pane fade" id="pane-sesi" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-items-center mb-0">
                                <thead>
                                    <tr>
                                        <th>Sesi</th>
                                        <th>Tanggal</th>
                                        <th>Status Sesi</th>
                                        <th class="text-center">Hadir</th>
                                        <th class="text-center">Izin</th>
                                        <th class="text-center">Sakit</th>
                                        <th class="text-center">Alpha</th>
                                        <th class="text-center">Belum Absen</th>
                                        <th style="width: 180px;">% Hadir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($sessionSummaries as $sess)
                                        <tr>
                                            <td>
                                                <span class="font-weight-bold">Sesi {{ $sess['number'] }}</span>
                                                <div class="text-xs text-muted">{{ $sess['name'] }}</div>
                                            </td>
                                            <td class="text-xs">{{ $sess['date']?->format('d-m-Y') ?? 'Fleksibel' }}</td>
                                            <td>
                                                <span class="badge bg-gradient-{{ $sess['is_open'] ? 'info' : 'secondary' }} text-xxs">
                                                    {{ $sess['is_open'] ? 'Dibuka' : 'Ditutup' }}
                                                </span>
                                            </td>
                                            <td class="text-center text-success font-weight-bold">{{ $sess['hadir'] }}</td>
                                            <td class="text-center text-info">{{ $sess['izin'] }}</td>
                                            <td class="text-center text-warning">{{ $sess['sakit'] }}</td>
                                            <td class="text-center text-danger">{{ $sess['alpha'] }}</td>
                                            <td class="text-center text-muted">{{ $sess['belum'] }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="text-xs font-weight-bold">{{ number_format($sess['percent'], 1) }}%</span>
                                                    <div class="progress w-100" style="height: 6px;">
                                                        <div class="progress-bar bg-gradient-success" style="width: {{ min(100, $sess['percent']) }}%;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 3: Rekap Per Ruangan / Gugus -->
                    <div class="tab-pane fade" id="pane-ruangan" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-items-center mb-0">
                                <thead>
                                    <tr>
                                        <th>Ruangan</th>
                                        <th>Lokasi / Gugus</th>
                                        <th>Kelompok</th>
                                        <th class="text-center">Peserta / Kuota</th>
                                        <th class="text-center">Hadir Lengkap</th>
                                        <th class="text-center">Belum Lengkap</th>
                                        <th style="width: 180px;">Rata-rata Hadir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($roomSummaries as $rm)
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold">{{ $rm['room_code'] }}</div>
                                                <small class="text-muted">{{ $rm['room_name'] }}</small>
                                            </td>
                                            <td class="text-xs">{{ $rm['location_name'] }}</td>
                                            <td>
                                                @if ($rm['group'])
                                                    <span class="badge bg-gradient-primary text-xxs">Kode {{ $rm['group'] }}</span>
                                                @else
                                                    <span class="text-xs text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center text-xs font-weight-bold">
                                                {{ $rm['student_count'] }} / {{ $rm['capacity'] ?? '∞' }}
                                            </td>
                                            <td class="text-center text-success font-weight-bold">{{ $rm['complete_count'] }}</td>
                                            <td class="text-center text-warning">{{ $rm['not_complete_count'] }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="text-xs font-weight-bold">{{ number_format($rm['average_percent'], 1) }}%</span>
                                                    <div class="progress w-100" style="height: 6px;">
                                                        <div class="progress-bar bg-gradient-primary" style="width: {{ min(100, $rm['average_percent']) }}%;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">Belum ada data ruangan untuk ditampilkan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            $('#reportStudentTable').DataTable({
                pageLength: 25,
                order: [[1, 'asc']],
                language: {
                    emptyTable: 'Tidak ada data absensi sesuai filter yang dipilih.',
                    search: 'Cari cepat:'
                }
            });
        });
    </script>
@endpush
