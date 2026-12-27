@php
    $theme = $template->theme ?? 'classic';
    $primary = $template->primary_color ?: '#123456';
    $accent = $template->accent_color ?: '#c99d3b';
    $bgUrl = $template->backgroundUrl();
    $logoUrl = $template->logoUrl();
    $signers = $template->signerSlots(false);
    $signerColClass = count($signers) === 3 ? 'col-4' : 'col-6';
    $isPreview = $isPreview ?? false;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat | {{ $student->name }} - {{ $activity->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --cert-primary: {{ $primary }};
            --cert-accent: {{ $accent }};
        }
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
            height: 210mm;
            margin: 0 auto;
            background: #ffffff;
            position: relative;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.14);
            box-sizing: border-box;
            overflow: hidden;
        }
        .cert-bg-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
        }
        .cert-inner-layout {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 100%;
            box-sizing: border-box;
        }
        .certificate-content {
            position: relative;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }

        /* ====== QR VERIFIKASI DI POJOK KANAN ATAS ====== */
        .cert-qr-corner {
            position: absolute;
            top: 0;
            right: 0;
            z-index: 5;
            text-align: center;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 5px 6px;
            width: 92px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
        }
        .cert-qr-corner img {
            width: 68px;
            height: 68px;
            display: block;
            margin: 0 auto 3px;
        }
        .cert-qr-corner .qr-label {
            font-size: 8.5px;
            font-weight: 700;
            color: var(--cert-primary);
            line-height: 1.2;
        }
        .cert-qr-corner .qr-note {
            font-size: 7.5px;
            color: #475569;
            line-height: 1.2;
            margin-top: 1px;
        }

        /* ====== THEME: CLASSIC ====== */
        .theme-classic .cert-inner-layout {
            padding: 12mm;
        }
        .theme-classic .certificate-frame {
            border: 6px solid var(--cert-primary);
            padding: 6px;
            height: 100%;
            box-sizing: border-box;
        }
        .theme-classic .certificate-content {
            border: 2px solid var(--cert-accent);
            padding: 10mm 14mm;
            background: radial-gradient(circle at top right, color-mix(in srgb, var(--cert-accent) 10%, transparent), transparent 45%),
                        radial-gradient(circle at bottom left, color-mix(in srgb, var(--cert-primary) 8%, transparent), transparent 45%);
        }
        .theme-classic .cert-qr-corner {
            top: 4mm;
            right: 5mm;
        }

        /* ====== THEME: MODERN ====== */
        .theme-modern .cert-inner-layout {
            display: flex;
        }
        .theme-modern .modern-stripe {
            width: 24mm;
            height: 100%;
            background: linear-gradient(180deg, var(--cert-primary) 0%, color-mix(in srgb, var(--cert-primary) 78%, var(--cert-accent)) 100%);
            position: relative;
            flex-shrink: 0;
        }
        .theme-modern .modern-stripe::after {
            content: '';
            position: absolute;
            top: 0;
            right: -6px;
            width: 6px;
            height: 100%;
            background: var(--cert-accent);
        }
        .theme-modern .certificate-frame {
            flex: 1;
            padding: 12mm 16mm 10mm 16mm;
            box-sizing: border-box;
        }
        .theme-modern .cert-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            letter-spacing: 6px;
            font-size: 40px;
        }
        .theme-modern .recipient-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            border-bottom: 3px solid var(--cert-accent);
        }

        /* ====== THEME: FORMAL ====== */
        .theme-formal {
            background: #fdfaf3;
        }
        .theme-formal .cert-inner-layout {
            padding: 12mm;
        }
        .theme-formal .certificate-frame {
            border: 3px double var(--cert-primary);
            height: 100%;
            padding: 10mm 14mm;
            box-sizing: border-box;
            position: relative;
        }
        .theme-formal .corner {
            position: absolute;
            width: 26px;
            height: 26px;
            border-color: var(--cert-accent);
            border-style: solid;
        }
        .theme-formal .corner-tl { top: 8px; left: 8px; border-width: 4px 0 0 4px; }
        .theme-formal .corner-tr { top: 8px; right: 8px; border-width: 4px 4px 0 0; }
        .theme-formal .corner-bl { bottom: 8px; left: 8px; border-width: 0 0 4px 4px; }
        .theme-formal .corner-br { bottom: 8px; right: 8px; border-width: 0 4px 4px 0; }
        .theme-formal .cert-qr-corner {
            top: 0;
            right: 0;
        }

        /* ====== THEME: CUSTOM BACKGROUND ====== */
        .theme-custom_bg .cert-inner-layout {
            padding: 14mm 18mm;
        }
        .theme-custom_bg .certificate-frame {
            height: 100%;
            box-sizing: border-box;
        }

        /* Shared Typography */
        .cert-title {
            font-family: 'Cinzel', serif;
            color: var(--cert-primary);
            letter-spacing: 5px;
            font-size: 38px;
            font-weight: 700;
            margin-bottom: 4px;
            line-height: 1.1;
        }
        .cert-subtitle {
            color: var(--cert-accent);
            letter-spacing: 2px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
        }
        .recipient-name {
            font-family: 'Playfair Display', serif;
            font-size: 35px;
            font-weight: 700;
            color: var(--cert-primary);
            border-bottom: 2px solid var(--cert-accent);
            display: inline-block;
            padding: 0 24px 6px;
            margin: 8px 0;
            line-height: 1.2;
        }
        .signature-wrap {
            min-height: 50px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }
        .signature-img {
            max-height: 48px;
            max-width: 165px;
            object-fit: contain;
        }
        .signature-line {
            border-top: 1.5px solid var(--cert-primary);
            width: 200px;
            max-width: 85%;
            margin: 3px auto 5px;
        }
        .preview-ribbon {
            position: fixed;
            top: 12px;
            left: 12px;
            background: #f59e0b;
            color: #111827;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            z-index: 99;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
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
    @if ($isPreview)
        <div class="preview-ribbon no-print">MODE PRATINJAU TEMPLATE</div>
    @endif

    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary me-2">Cetak / Simpan PDF</button>
        @if ($isPreview)
            <a href="{{ route('sertifikat.template.index', ['activity_id' => $activity->id]) }}" class="btn btn-secondary">Kembali ke Editor Template</a>
        @else
            <a href="{{ route('sertifikat.index') }}" class="btn btn-secondary">Kembali</a>
        @endif
    </div>

    <div class="certificate-wrapper theme-{{ $theme }}">
        @if ($bgUrl)
            <img src="{{ $bgUrl }}" alt="Background Sertifikat" class="cert-bg-image">
        @endif

        <div class="cert-inner-layout">
            @if ($theme === 'modern')
                <div class="modern-stripe"></div>
            @endif

            <div class="certificate-frame">
                @if ($theme === 'formal')
                    <span class="corner corner-tl"></span>
                    <span class="corner corner-tr"></span>
                    <span class="corner corner-bl"></span>
                    <span class="corner corner-br"></span>
                @endif

                <div class="certificate-content text-center">
                    {{-- QR Verifikasi di Pojok Kanan Atas --}}
                    @if ($template->show_qr)
                        <div class="cert-qr-corner">
                            <img src="{{ $qrCode }}" alt="QR Verifikasi Sertifikat">
                            <div class="qr-label">{{ $template->qr_title ?: 'Verifikasi Keaslian' }}</div>
                            <div class="qr-note">{{ $template->qr_note ?: 'Scan QR Code' }}</div>
                            <div class="qr-note">Terbit: {{ $certificate->issued_at->format('d-m-Y') }}</div>
                        </div>
                    @endif

                    {{-- Header --}}
                    <div>
                        @if ($template->show_logo)
                            <img src="{{ $logoUrl }}" alt="Logo" style="height: 60px;" class="mb-2">
                        @endif
                        <div class="fw-bold text-uppercase" style="color: var(--cert-primary); font-size: 14px; letter-spacing: 2px;">
                            {{ $template->institution_name }}
                        </div>
                        <h1 class="cert-title mt-2">{{ $template->title }}</h1>
                        <div class="cert-subtitle">
                            {{ trim(($template->number_prefix ? $template->number_prefix . ' ' : '') . $certificate->certificate_number) }}
                        </div>
                    </div>

                    {{-- Isi Sertifikat --}}
                    <div class="my-2">
                        <p class="mb-1 text-muted">{{ $template->intro_text }}</p>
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

                        <p class="mt-3 mb-1 mx-auto" style="max-width: 720px; font-size: 14.5px; line-height: 1.65; color: #334155;">
                            {!! $bodyHtml !!}
                        </p>
                    </div>

                    {{-- Blok Tanda Tangan (Min 2, Maks 3) --}}
                    <div class="mt-1">
                        <div class="mb-2" style="font-size: 12.5px; color: #334155;">
                            {{ $template->sign_city ?: 'Palu' }}, {{ $certificate->issued_at->translatedFormat('d F Y') }}
                        </div>
                        <div class="row g-2 justify-content-center align-items-end">
                            @foreach ($signers as $signer)
                                <div class="{{ $signerColClass }} text-center">
                                    <div class="fw-semibold" style="font-size: 12.5px; color: #334155; min-height: 18px;">
                                        {{ $signer['title'] }}
                                    </div>
                                    <div class="signature-wrap">
                                        @if (! empty($signer['image_url']))
                                            <img src="{{ $signer['image_url'] }}" alt="Tanda Tangan" class="signature-img">
                                        @endif
                                    </div>
                                    <div class="signature-line"></div>
                                    <div class="fw-bold" style="font-size: 12.5px; color: var(--cert-primary);">{{ $signer['name'] }}</div>
                                    @if (! empty($signer['nip']))
                                        <div style="font-size: 10.5px; color: #475569;">{{ $signer['nip'] }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
