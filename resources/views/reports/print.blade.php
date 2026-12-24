<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Absensi | {{ $selectedActivity?->name ?? 'Kemahasiswaan' }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 11px; margin: 0; }
        .header { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 12px; }
        .header h2 { margin: 0; font-size: 16px; text-transform: uppercase; letter-spacing: 0.5px; }
        .header p { margin: 3px 0 0; font-size: 11px; color: #4b5563; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 10px; color: #374151; }
        .kpi-row { display: flex; gap: 10px; margin-bottom: 12px; }
        .kpi-box { flex: 1; border: 1px solid #d1d5db; border-radius: 4px; padding: 6px 10px; background: #f9fafb; }
        .kpi-box .label { font-size: 9px; text-transform: uppercase; color: #6b7280; }
        .kpi-box .value { font-size: 15px; font-weight: bold; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #9ca3af; padding: 4px 6px; text-align: left; }
        th { background: #e5e7eb; font-size: 10px; text-transform: uppercase; }
        .text-center { text-align: center; }
        .status-hadir { color: #047857; font-weight: bold; }
        .status-izin { color: #0369a1; font-weight: bold; }
        .status-sakit { color: #b45309; font-weight: bold; }
        .status-alpha { color: #b91c1c; font-weight: bold; }
        .footer { margin-top: 18px; display: flex; justify-content: flex-end; }
        .signature { width: 220px; text-align: center; font-size: 11px; }
        .signature .space { height: 52px; }
        .no-print { margin-bottom: 12px; text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>

<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 6px 14px; background: #2563eb; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="header">
        <h2>Laporan Rekapitulasi Absensi Kegiatan {{ $selectedActivity?->name ?? '' }}</h2>
        <p>Kemahasiswaan Universitas Tadulako &mdash; Jumlah Sesi Aktif: {{ $maxSessions }} Sesi</p>
    </div>

    <div class="meta">
        <div>
            <strong>Filter:</strong>
            {{ ! empty($filterSummary) ? implode(' | ', $filterSummary) : 'Seluruh Peserta' }}
        </div>
        <div>
            <strong>Dicetak:</strong> {{ now()->format('d-m-Y H:i:s') }}
            &bull; <strong>Oleh:</strong> {{ auth()->user()->name }}
        </div>
    </div>

    <div class="kpi-row">
        <div class="kpi-box">
            <div class="label">Total Peserta</div>
            <div class="value">{{ $kpi['total_students'] }}</div>
        </div>
        <div class="kpi-box">
            <div class="label">Hadir Lengkap (Sertifikat)</div>
            <div class="value">{{ $kpi['complete_count'] }}</div>
        </div>
        <div class="kpi-box">
            <div class="label">Izin / Sakit</div>
            <div class="value">{{ $kpi['izin_sakit_count'] }} (I: {{ $kpi['izin_count'] }}, S: {{ $kpi['sakit_count'] }})</div>
        </div>
        <div class="kpi-box">
            <div class="label">Rata-rata Kehadiran</div>
            <div class="value">{{ number_format($kpi['average_percent'], 1) }}%</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th style="width: 92px;">NIM</th>
                <th>Nama Mahasiswa</th>
                <th>Program Studi</th>
                <th style="width: 68px;">Ruangan</th>
                <th style="width: 78px;">Mode</th>
                @for ($s = 1; $s <= $maxSessions; $s++)
                    <th class="text-center" style="width: 68px;">Sesi {{ $s }}</th>
                @endfor
                <th class="text-center" style="width: 52px;">Hadir</th>
                <th style="width: 112px;">Status Akhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($studentRows as $idx => $row)
                @php $student = $row['student']; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $student->nim }}</td>
                    <td>{{ $student->name }}</td>
                    <td>{{ $student->studyProgram?->name ?? '-' }}</td>
                    <td>{{ $student->room?->code ?? '-' }}</td>
                    <td>{{ $row['group_label'] }}</td>
                    @for ($s = 1; $s <= $maxSessions; $s++)
                        @php $att = $row['sessions'][$s] ?? null; @endphp
                        <td class="text-center">
                            @if ($att)
                                <span class="status-{{ $att->status }}">{{ strtoupper($att->status) }}</span>
                                @if ($att->registered_at)
                                    <br><small>{{ $att->registered_at->format('d/m H:i') }}</small>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                    @endfor
                    <td class="text-center">{{ $row['hadir_count'] }}/{{ $maxSessions }}</td>
                    <td>{{ $row['final_status_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 8 + $maxSessions }}" class="text-center">Tidak ada data sesuai filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <div class="signature">
            <div>Palu, {{ now()->format('d-m-Y') }}</div>
            <div>{{ auth()->user()->isPetugas() ? 'Petugas Ruangan' : 'Admin Kemahasiswaan' }}</div>
            <div class="space"></div>
            <div><strong>{{ auth()->user()->name }}</strong></div>
        </div>
    </div>
</body>

</html>
