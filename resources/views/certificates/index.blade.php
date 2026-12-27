@extends('layouts.app')

@section('content')
    <section class="section">
        @if ($isStudent)
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Sertifikat Kegiatan Saya</h6>
                    <small class="text-muted">Sertifikat hanya diberikan otomatis kepada peserta dengan status <strong>HADIR lengkap</strong> di seluruh sesi kegiatan.</small>
                </div>
                <div class="card-body">
                    <div class="row">
                        @forelse ($items as $item)
                            @php
                                $act = $item['activity'];
                                $elig = $item['eligibility'];
                                $cert = $item['certificate'];
                                $pct = $elig['required_count'] > 0 ? round(($elig['completed_count'] / $elig['required_count']) * 100) : 0;
                            @endphp
                            <div class="col-md-6 mb-4">
                                <div class="card border shadow-none h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h5 class="mb-0">{{ $act->name }}</h5>
                                                <small class="text-muted">
                                                    {{ $act->start_date?->format('d M Y') ?? '-' }} - {{ $act->end_date?->format('d M Y') ?? '-' }}
                                                </small>
                                            </div>
                                            @if ($elig['eligible'])
                                                <span class="badge bg-gradient-success">Hadir Lengkap</span>
                                            @else
                                                <span class="badge bg-gradient-warning">Belum Lengkap</span>
                                            @endif
                                        </div>

                                        <div class="mb-2 mt-3">
                                            <div class="d-flex justify-content-between text-xs mb-1">
                                                <span>Progres Kehadiran (Hadir)</span>
                                                <strong>{{ $elig['completed_count'] }} / {{ $elig['required_count'] }} Sesi ({{ $pct }}%)</strong>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-gradient-{{ $elig['eligible'] ? 'success' : 'info' }}"
                                                    style="width: {{ $pct }}%"></div>
                                            </div>
                                        </div>

                                        @if (! $elig['eligible'])
                                            <p class="text-xs text-danger mb-3">
                                                Sesi yang belum hadir:
                                                <strong>{{ implode(', ', array_map(fn ($s) => 'Sesi ' . $s, $elig['missing_sessions'])) }}</strong>
                                            </p>
                                            <button type="button" class="btn btn-secondary btn-sm mb-0" disabled>
                                                <i class="fa fa-lock me-1"></i> Sertifikat Belum Tersedia
                                            </button>
                                        @else
                                            @if ($cert)
                                                <p class="text-xs text-muted mb-3">Nomor: <strong>{{ $cert->certificate_number }}</strong></p>
                                            @endif
                                            <a href="{{ route('sertifikat.show', [$act, $student->nim]) }}" target="_blank" class="btn btn-success btn-sm mb-0">
                                                <i class="fa fa-certificate me-1"></i> Cetak / Download Sertifikat
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted mb-0">Belum ada kegiatan terdaftar.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        @else
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="mb-0">Kelayakan &amp; Penerbitan Sertifikat Peserta</h6>
                        <small class="text-muted">Hanya peserta dengan kehadiran <strong>HADIR lengkap</strong> di semua sesi yang berhak mencetak sertifikat.</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('sertifikat.template.index', $selectedActivity ? ['activity_id' => $selectedActivity->id] : []) }}"
                                class="btn btn-primary btn-sm mb-0">
                                <i class="fa fa-palette me-1"></i> Atur Template &amp; Isi
                            </a>
                        @endif
                        <form method="GET" action="{{ route('sertifikat.index') }}" class="d-flex gap-2">
                            <select name="activity_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                @foreach ($activities as $act)
                                    <option value="{{ $act->id }}" {{ $selectedActivity?->id === $act->id ? 'selected' : '' }}>
                                        {{ $act->name }} {{ $act->is_active ? '(Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-items-center mb-0" id="certificatesTable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NIM</th>
                                    <th>Nama</th>
                                    <th>Ruangan</th>
                                    <th>Kehadiran</th>
                                    <th>Status Kelayakan</th>
                                    <th>No. Sertifikat</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $index => $row)
                                    @php
                                        $student = $row['student'];
                                        $elig = $row['eligibility'];
                                        $cert = $row['certificate'];
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td class="font-weight-bold">{{ $student->nim }}</td>
                                        <td>{{ $student->name }}</td>
                                        <td>{{ $student->room?->code ?? '-' }}</td>
                                        <td>
                                            <strong>{{ $elig['completed_count'] }} / {{ $elig['required_count'] }} Sesi</strong>
                                            @if (! empty($elig['missing_sessions']))
                                                <div class="text-xxs text-danger">
                                                    Kurang: {{ implode(', ', array_map(fn ($s) => 'S' . $s, $elig['missing_sessions'])) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($elig['eligible'])
                                                <span class="badge bg-gradient-success">Berhak Sertifikat</span>
                                            @else
                                                <span class="badge bg-gradient-secondary">Belum Lengkap</span>
                                            @endif
                                        </td>
                                        <td class="text-xs">{{ $cert?->certificate_number ?? '-' }}</td>
                                        <td>
                                            @if ($elig['eligible'] && $selectedActivity)
                                                <a href="{{ route('sertifikat.show', [$selectedActivity, $student->nim]) }}"
                                                    target="_blank" class="btn btn-success btn-sm mb-0">
                                                    <i class="fa fa-certificate me-1"></i> Cetak
                                                </a>
                                            @else
                                                <button type="button" class="btn btn-secondary btn-sm mb-0" disabled>
                                                    <i class="fa fa-lock"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            if ($('#certificatesTable').length) {
                $('#certificatesTable').DataTable();
            }
        });
    </script>
@endpush
