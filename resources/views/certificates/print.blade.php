<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat | {{ $student->name }} - {{ $activity->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #eef2f6;
            margin: 0;
            padding: 20px;
        }
        .certificate-wrapper {
            width: 297mm;
            min-height: 210mm;
            margin: 0 auto;
            background: #ffffff;
            position: relative;
            padding: 14mm;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12);
            box-sizing: border-box;
        }
        .certificate-border-outer {
            border: 6px solid #123456;
            padding: 6px;
            height: 100%;
            min-height: 182mm;
            box-sizing: border-box;
        }
        .certificate-border-inner {
            border: 2px solid #c99d3b;
            padding: 14mm 18mm;
            height: 100%;
            min-height: 175mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
            background: radial-gradient(circle at top right, rgba(201, 157, 59, 0.08), transparent 45%),
                        radial-gradient(circle at bottom left, rgba(18, 52, 86, 0.06), transparent 45%);
        }
        .cert-title {
            font-family: 'Cinzel', serif;
            color: #123456;
            letter-spacing: 5px;
            font-size: 38px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .cert-subtitle {
            color: #c99d3b;
            letter-spacing: 3px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
        }
        .recipient-name {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 700;
            color: #123456;
            border-bottom: 2px solid #c99d3b;
            display: inline-block;
            padding: 0 24px 6px;
            margin: 10px 0;
        }
        .signature-line {
            border-top: 1.5px solid #123456;
            width: 220px;
            margin: 48px auto 6px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .certificate-wrapper {
                box-shadow: none;
                margin: 0;
            }
        }
    </style>
</head>

<body>
    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary me-2">Cetak / Simpan PDF</button>
        <a href="{{ route('sertifikat.index') }}" class="btn btn-secondary">Kembali</a>
    </div>

    <div class="certificate-wrapper">
        <div class="certificate-border-outer">
            <div class="certificate-border-inner text-center">
                <div>
                    <img src="{{ asset('assets/img/logo.png') }}" alt="Logo UNTAD" style="height: 64px;" class="mb-2">
                    <div class="fw-bold text-uppercase" style="color: #123456; font-size: 14px; letter-spacing: 2px;">
                        Kemahasiswaan Universitas Tadulako
                    </div>
                    <h1 class="cert-title mt-2">SERTIFIKAT</h1>
                    <div class="cert-subtitle">Nomor: {{ $certificate->certificate_number }}</div>
                </div>

                <div class="my-3">
                    <p class="mb-1 text-muted">Diberikan kepada:</p>
                    <div class="recipient-name">{{ strtoupper($student->name) }}</div>
                    <div class="fw-semibold" style="color: #334155;">
                        NIM: {{ $student->nim }}
                        @if ($student->studyProgram)
                            &nbsp;|&nbsp; {{ $student->studyProgram->name }}
                        @endif
                        @if ($student->faculty)
                            &nbsp;({{ $student->faculty->name }})
                        @endif
                    </div>

                    <p class="mt-3 mb-1 mx-auto" style="max-width: 680px; font-size: 15px; line-height: 1.7; color: #334155;">
                        Atas partisipasi aktif dan kehadiran lengkap (<strong>{{ $eligibility['completed_count'] }} dari {{ $eligibility['required_count'] }} sesi</strong>) sebagai <strong>PESERTA</strong> dalam kegiatan
                        <strong style="color: #123456;">{{ $activity->name }}</strong>
                        @if ($activity->start_date)
                            yang diselenggarakan pada tanggal
                            <strong>{{ $activity->start_date->translatedFormat('d F Y') }}</strong>
                            @if ($activity->end_date && ! $activity->end_date->isSameDay($activity->start_date))
                                s/d <strong>{{ $activity->end_date->translatedFormat('d F Y') }}</strong>
                            @endif
                        @endif
                        di <strong>{{ $activity->location ?: 'Universitas Tadulako' }}</strong>
                        @if ($student->room?->location)
                            ({{ $student->room->location->name }})
                        @endif.
                    </p>
                </div>

                <div class="row align-items-end mt-2">
                    <div class="col-4 text-start">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $qrCode }}" alt="QR Verifikasi Sertifikat" style="width: 84px; height: 84px; border: 1px solid #cbd5e1; padding: 3px; background: #fff;">
                            <div style="font-size: 11px; color: #475569;">
                                <div class="fw-bold text-dark">Verifikasi Keaslian</div>
                                <div>Scan QR Code untuk memeriksa validitas sertifikat.</div>
                                <div>Terbit: {{ $certificate->issued_at->format('d-m-Y') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-4"></div>
                    <div class="col-4 text-center">
                        <div style="font-size: 13px;">Palu, {{ $certificate->issued_at->translatedFormat('d F Y') }}</div>
                        <div class="fw-semibold" style="font-size: 13px;">Wakil Rektor Bidang Kemahasiswaan</div>
                        <div class="signature-line"></div>
                        <div class="fw-bold" style="font-size: 13px; color: #123456;">Kemahasiswaan Universitas Tadulako</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
