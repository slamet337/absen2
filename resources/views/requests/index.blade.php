@extends('layouts.app')

@section('content')
    <section class="section">
        @if (auth()->user()->isMahasiswa())
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="mb-0">Ajukan Request Absen Susulan / Izin / Sakit</h6>
                        <small class="text-muted">Kegiatan Aktif: <strong>{{ $activeActivity?->name ?? '-' }}</strong></small>
                    </div>
                    <span class="badge bg-gradient-{{ $usedQuota >= $maxQuota ? 'danger' : 'info' }} px-3 py-2">
                        Kuota Request Terpakai: {{ $usedQuota }} / {{ $maxQuota }}
                    </span>
                </div>
                <div class="card-body">
                    @if ($usedQuota >= $maxQuota)
                        <div class="alert alert-danger text-white mb-0">
                            Anda sudah mencapai batas maksimal <strong>{{ $maxQuota }} kali request absen</strong> untuk kegiatan ini.
                        </div>
                    @else
                        <form action="{{ route('request-absen.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Tanggal Absen</label>
                                    <input type="date" class="form-control" name="request_date"
                                        value="{{ old('request_date', now()->toDateString()) }}" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Sesi Absen (Maks {{ $maxSessions }})</label>
                                    <select class="form-select" name="session_number" required>
                                        @if ($sessions->isNotEmpty())
                                            @foreach ($sessions as $sess)
                                                <option value="{{ $sess->session_number }}">Sesi {{ $sess->session_number }} - {{ $sess->name }}</option>
                                            @endforeach
                                        @else
                                            @for ($i = 1; $i <= $maxSessions; $i++)
                                                <option value="{{ $i }}">Sesi {{ $i }}</option>
                                            @endfor
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Jenis Pengajuan</label>
                                    <select class="form-select" name="type" required>
                                        <option value="susulan">Absen Susulan (Hadir)</option>
                                        <option value="izin">Izin</option>
                                        <option value="sakit">Sakit</option>
                                    </select>
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Alasan Pengajuan</label>
                                    <textarea class="form-control" name="reason" rows="2" placeholder="Jelaskan alasan pengajuan absen..." required>{{ old('reason') }}</textarea>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Lampiran Bukti (PDF/JPG/PNG, opsional, maks 3MB)</label>
                                    <input type="file" class="form-control" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm mb-0">
                                <i class="fa fa-paper-plane me-1"></i> Kirim Request Absen
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">
                    Daftar Request Absen
                    @if (auth()->user()->isPetugas())
                        (Ruangan {{ auth()->user()->room?->code ?? '-' }})
                    @endif
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-items-center mb-0" id="requestsTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                @if (! auth()->user()->isMahasiswa())
                                    <th>Mahasiswa</th>
                                    <th>Ruangan</th>
                                @endif
                                <th>Tanggal &amp; Sesi</th>
                                <th>Jenis</th>
                                <th>Alasan &amp; Bukti</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $index => $req)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    @if (! auth()->user()->isMahasiswa())
                                        <td>
                                            <div class="font-weight-bold">{{ $req->student?->nim }}</div>
                                            <small>{{ $req->student?->name }}</small>
                                        </td>
                                        <td>{{ $req->room?->code ?? '-' }}</td>
                                    @endif
                                    <td>
                                        <div>{{ $req->request_date?->format('d-m-Y') }}</div>
                                        <span class="badge bg-gradient-info">Sesi {{ $req->session_number }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-gradient-secondary">{{ strtoupper($req->type) }}</span>
                                    </td>
                                    <td>
                                        <div>{{ $req->reason }}</div>
                                        @if ($req->attachment_path)
                                            <a href="{{ Storage::url($req->attachment_path) }}" target="_blank" class="text-primary text-xs">
                                                <i class="fa fa-paperclip"></i> Lihat Lampiran
                                            </a>
                                        @endif
                                        @if ($req->review_notes)
                                            <div class="text-xs text-muted">Catatan: {{ $req->review_notes }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($req->status === 'approved')
                                            <span class="badge bg-gradient-success">Disetujui</span>
                                        @elseif ($req->status === 'rejected')
                                            <span class="badge bg-gradient-danger">Ditolak</span>
                                        @else
                                            <span class="badge bg-gradient-warning">Menunggu</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ((auth()->user()->isAdmin() || auth()->user()->isPetugas()) && $req->status === 'pending')
                                            <form action="{{ route('request-absen.approve', $req) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm mb-0" title="Setujui & Catat Kehadiran">
                                                    <i class="fa fa-check"></i> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('request-absen.reject', $req) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-danger btn-sm mb-0" title="Tolak">
                                                    <i class="fa fa-times"></i> Tolak
                                                </button>
                                            </form>
                                        @elseif (auth()->user()->isMahasiswa() && $req->status === 'pending')
                                            <form action="{{ route('request-absen.destroy', $req) }}" method="POST" class="d-inline"
                                                onsubmit="return confirm('Batalkan request absen ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm mb-0">
                                                    <i class="fa fa-trash"></i> Batalkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-muted">{{ $req->reviewer?->name ?? '-' }}</span>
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
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            $('#requestsTable').DataTable();
        });
    </script>
@endpush
