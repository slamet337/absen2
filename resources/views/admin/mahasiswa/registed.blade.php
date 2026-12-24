@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Data Mahasiswa Teregistrasi ({{ $activeActivity?->name ?? 'Semua Kegiatan' }})</h6>
                <a href="{{ route('registrasi.index') }}" class="btn btn-primary btn-sm mb-0">
                    <i class="fa fa-chevron-circle-left me-1"></i> Kembali ke Registrasi
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="registedTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama</th>
                                <th>Program Studi</th>
                                <th>Ruangan</th>
                                <th>Sesi</th>
                                <th>Tangkapan Peta</th>
                                <th>Tanggal</th>
                                <th>Waktu Registrasi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attendances as $index => $attendance)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="font-weight-bold">{{ $attendance->student?->nim }}</td>
                                    <td>{{ $attendance->student?->name }}</td>
                                    <td>{{ $attendance->student?->studyProgram?->name ?? '-' }}</td>
                                    <td>{{ $attendance->room?->code ?? '-' }}</td>
                                    <td><span class="badge bg-gradient-info">Sesi {{ $attendance->session_number }}</span></td>
                                    <td>
                                        @if ($attendance->latitude && $attendance->longitude)
                                            <a href="https://www.google.com/maps?q={{ $attendance->latitude }},{{ $attendance->longitude }}"
                                                target="_blank" class="badge bg-gradient-primary">
                                                <i class="fa fa-map-marker-alt me-1"></i>
                                                Peta {{ $attendance->distance_meters !== null ? '(' . $attendance->distance_meters . 'm)' : '' }}
                                            </a>
                                        @else
                                            <span class="text-muted text-xs">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $attendance->attendance_date?->format('d-m-Y') }}</td>
                                    <td>{{ $attendance->registered_at?->format('H:i:s') }}</td>
                                    <td>
                                        <span class="badge bg-gradient-{{ $attendance->status === 'hadir' ? 'success' : ($attendance->status === 'izin' ? 'info' : 'warning') }}">
                                            {{ strtoupper($attendance->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            $('#registedTable').DataTable();
        });
    </script>
@endpush
