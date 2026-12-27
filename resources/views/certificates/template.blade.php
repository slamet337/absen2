@extends('layouts.app')

@section('content')
    @php
        $signerSlots = $template->signerSlots(true);
        $currentSignerCount = (int) old('signer_count', $template->resolvedSignerCount());
        $currentSignerCount = max(2, min(3, $currentSignerCount));
    @endphp
    <section class="section">
        <!-- Header & Pemilih Kegiatan -->
        <div class="card mb-4">
            <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h6 class="mb-0"><i class="fa fa-palette text-primary me-1"></i> Editor Template &amp; Isi Sertifikat</h6>
                    <small class="text-muted">Ubah desain visual, warna, logo, background, tanda tangan (min 2, maks 3), serta seluruh isi teks sertifikat per kegiatan.</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('sertifikat.template.index') }}" class="d-flex align-items-center gap-2">
                        <label class="text-xs text-muted mb-0 text-nowrap">Kegiatan:</label>
                        <select name="activity_id" class="form-select form-select-sm" style="min-width: 210px;" onchange="this.form.submit()">
                            @foreach ($activities as $act)
                                <option value="{{ $act->id }}" {{ $selectedActivity?->id === $act->id ? 'selected' : '' }}>
                                    {{ $act->name }} {{ $act->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                    <a href="{{ route('sertifikat.index', $selectedActivity ? ['activity_id' => $selectedActivity->id] : []) }}" class="btn btn-outline-secondary btn-sm mb-0">
                        <i class="fa fa-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        @if (! $selectedActivity)
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    Belum ada kegiatan yang terdaftar. Silakan tambahkan kegiatan terlebih dahulu di menu Kegiatan.
                </div>
            </div>
        @else
            <div class="row g-4">
                <!-- Kolom Kiri: Form Editor -->
                <div class="col-xl-5">
                    <form action="{{ route('sertifikat.template.update', $selectedActivity) }}" method="POST" enctype="multipart/form-data" id="templateForm">
                        @csrf
                        @method('PUT')

                        <div class="card">
                            <div class="card-header pb-0">
                                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-content" type="button" role="tab">
                                            <i class="fa fa-font me-1"></i> Isi &amp; Teks
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-signers" type="button" role="tab">
                                            <i class="fa fa-signature me-1"></i> Tanda Tangan
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-design" type="button" role="tab">
                                            <i class="fa fa-paint-brush me-1"></i> Desain
                                        </button>
                                    </li>
                                </ul>
                            </div>

                            <div class="card-body">
                                <div class="tab-content">
                                    <!-- Tab 1: Isi & Teks -->
                                    <div class="tab-pane fade show active" id="tab-content" role="tabpanel">
                                        <div class="mb-2">
                                            <label class="form-label text-xs mb-1">Nama Instansi / Header</label>
                                            <input type="text" name="institution_name" id="f_institution" class="form-control form-control-sm"
                                                value="{{ old('institution_name', $template->institution_name) }}" required>
                                        </div>

                                        <div class="row g-2 mb-2">
                                            <div class="col-md-7">
                                                <label class="form-label text-xs mb-1">Judul Sertifikat</label>
                                                <input type="text" name="title" id="f_title" class="form-control form-control-sm"
                                                    value="{{ old('title', $template->title) }}" required>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label text-xs mb-1">Label Peran</label>
                                                <input type="text" name="role_label" id="f_role" class="form-control form-control-sm"
                                                    value="{{ old('role_label', $template->role_label) }}" required placeholder="PESERTA">
                                            </div>
                                        </div>

                                        <div class="row g-2 mb-2">
                                            <div class="col-md-4">
                                                <label class="form-label text-xs mb-1">Prefix Nomor</label>
                                                <input type="text" name="number_prefix" id="f_num_prefix" class="form-control form-control-sm"
                                                    value="{{ old('number_prefix', $template->number_prefix) }}" placeholder="Nomor:">
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label text-xs mb-1">Format Nomor Sertifikat</label>
                                                <input type="text" name="number_pattern" id="f_num_pattern" class="form-control form-control-sm"
                                                    value="{{ old('number_pattern', $template->number_pattern) }}"
                                                    placeholder="{seq}/KMHS-UNTAD/{slug}/{year}">
                                                <small class="text-xxs text-muted">Token: <code>{seq}</code>, <code>{slug}</code>, <code>{year}</code> — atau ketik langsung mis. <code>0001/KMHS-UNTAD/PRESTASI/2026</code></small>
                                            </div>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label text-xs mb-1">Kalimat Pembuka</label>
                                            <input type="text" name="intro_text" id="f_intro" class="form-control form-control-sm"
                                                value="{{ old('intro_text', $template->intro_text) }}" required>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label text-xs mb-1">Isi Paragraf Sertifikat</label>
                                            <textarea name="body_text" id="f_body" rows="4" class="form-control form-control-sm" required>{{ old('body_text', $template->body_text) }}</textarea>
                                            <div class="mt-1">
                                                <div class="text-xxs text-muted mb-1">Klik placeholder untuk menyisipkan ke isi paragraf:</div>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach ($placeholders as $token => $desc)
                                                        <button type="button" class="btn btn-outline-primary btn-xs py-0 px-1 mb-0"
                                                            title="{{ $desc }}" onclick="insertPlaceholder('{{ $token }}')">
                                                            {{ $token }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>

                                        <hr class="horizontal dark my-3">
                                        <div class="row g-2">
                                            <div class="col-md-5">
                                                <label class="form-label text-xs mb-1">Judul QR (Kanan Atas)</label>
                                                <input type="text" name="qr_title" id="f_qr_title" class="form-control form-control-sm"
                                                    value="{{ old('qr_title', $template->qr_title) }}">
                                            </div>
                                            <div class="col-md-7">
                                                <label class="form-label text-xs mb-1">Catatan QR</label>
                                                <input type="text" name="qr_note" id="f_qr_note" class="form-control form-control-sm"
                                                    value="{{ old('qr_note', $template->qr_note) }}">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tab 2: Tanda Tangan (Min 2, Maks 3) -->
                                    <div class="tab-pane fade" id="tab-signers" role="tabpanel">
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label text-xs mb-1">Jumlah Tanda Tangan (Min 2, Maks 3)</label>
                                                <select name="signer_count" id="f_signer_count" class="form-select form-select-sm" required>
                                                    <option value="2" {{ $currentSignerCount === 2 ? 'selected' : '' }}>2 Tanda Tangan</option>
                                                    <option value="3" {{ $currentSignerCount === 3 ? 'selected' : '' }}>3 Tanda Tangan</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label text-xs mb-1">Kota Tanda Tangan</label>
                                                <input type="text" name="sign_city" id="f_city" class="form-control form-control-sm"
                                                    value="{{ old('sign_city', $template->sign_city) }}" required>
                                            </div>
                                        </div>

                                        @foreach ($signerSlots as $idx => $slot)
                                            <div class="border rounded p-2 mb-2 signer-card" id="signerCard{{ $idx }}"
                                                style="{{ $idx >= $currentSignerCount ? 'display:none;' : '' }}">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <strong class="text-xs text-primary">Penandatangan #{{ $idx + 1 }}</strong>
                                                    @if ($idx < 2)
                                                        <span class="badge bg-gradient-secondary text-xxs">Wajib</span>
                                                    @else
                                                        <span class="badge bg-gradient-info text-xxs">Slot ke-3</span>
                                                    @endif
                                                </div>

                                                <div class="mb-2">
                                                    <label class="form-label text-xxs mb-0">Jabatan</label>
                                                    <input type="text" name="signers[{{ $idx }}][title]" id="f_signer_title_{{ $idx }}"
                                                        class="form-control form-control-sm signer-required-{{ $idx }}"
                                                        value="{{ old("signers.{$idx}.title", $slot['title']) }}"
                                                        {{ $idx < $currentSignerCount ? 'required' : '' }}>
                                                </div>

                                                <div class="row g-2 mb-2">
                                                    <div class="col-7">
                                                        <label class="form-label text-xxs mb-0">Nama Penandatangan</label>
                                                        <input type="text" name="signers[{{ $idx }}][name]" id="f_signer_name_{{ $idx }}"
                                                            class="form-control form-control-sm signer-required-{{ $idx }}"
                                                            value="{{ old("signers.{$idx}.name", $slot['name']) }}"
                                                            {{ $idx < $currentSignerCount ? 'required' : '' }}>
                                                    </div>
                                                    <div class="col-5">
                                                        <label class="form-label text-xxs mb-0">NIP (Opsional)</label>
                                                        <input type="text" name="signers[{{ $idx }}][nip]" id="f_signer_nip_{{ $idx }}"
                                                            class="form-control form-control-sm"
                                                            value="{{ old("signers.{$idx}.nip", $slot['nip']) }}" placeholder="NIP. 19...">
                                                    </div>
                                                </div>

                                                <div>
                                                    <label class="form-label text-xxs mb-0">Gambar Tanda Tangan (PNG/JPG, maks 2MB)</label>
                                                    <input type="file" name="signature_images[{{ $idx }}]" id="f_sig_file_{{ $idx }}"
                                                        class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                                    @if (! empty($slot['image_path']))
                                                        <div class="form-check mt-1">
                                                            <input class="form-check-input" type="checkbox" name="remove_signatures[{{ $idx }}]" value="1" id="remove_sig_{{ $idx }}">
                                                            <label class="form-check-label text-xxs text-danger" for="remove_sig_{{ $idx }}">Hapus gambar TTD #{{ $idx + 1 }}</label>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- Tab 3: Desain & Gambar -->
                                    <div class="tab-pane fade" id="tab-design" role="tabpanel">
                                        <label class="form-label text-xs mb-1">Pilih Tema Template</label>
                                        <div class="row g-2 mb-3">
                                            @foreach ($themes as $key => $meta)
                                                <div class="col-6">
                                                    <label class="border rounded p-2 d-block h-100 cursor-pointer theme-option {{ old('theme', $template->theme) === $key ? 'border-primary bg-light' : '' }}"
                                                        style="cursor: pointer;">
                                                        <div class="d-flex align-items-center gap-2 mb-1">
                                                            <input type="radio" name="theme" value="{{ $key }}"
                                                                data-primary="{{ $meta['primary'] }}"
                                                                data-accent="{{ $meta['accent'] }}"
                                                                {{ old('theme', $template->theme) === $key ? 'checked' : '' }}
                                                                class="form-check-input mt-0">
                                                            <strong class="text-xs">{{ $meta['label'] }}</strong>
                                                        </div>
                                                        <div class="d-flex gap-1 mb-1">
                                                            <span style="width:18px;height:8px;border-radius:2px;background:{{ $meta['primary'] }};display:inline-block;"></span>
                                                            <span style="width:18px;height:8px;border-radius:2px;background:{{ $meta['accent'] }};display:inline-block;"></span>
                                                        </div>
                                                        <div class="text-xxs text-muted">{{ $meta['description'] }}</div>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <label class="form-label text-xs mb-1">Warna Utama</label>
                                                <input type="color" name="primary_color" id="f_primary" class="form-control form-control-sm form-control-color w-100"
                                                    value="{{ old('primary_color', $template->primary_color) }}">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label text-xs mb-1">Warna Aksen</label>
                                                <input type="color" name="accent_color" id="f_accent" class="form-control form-control-sm form-control-color w-100"
                                                    value="{{ old('accent_color', $template->accent_color) }}">
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap gap-3 mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="f_show_logo" name="show_logo" value="1"
                                                    {{ old('show_logo', $template->show_logo) ? 'checked' : '' }}>
                                                <label class="form-check-label text-xs" for="f_show_logo">Tampilkan Logo</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="f_show_qr" name="show_qr" value="1"
                                                    {{ old('show_qr', $template->show_qr) ? 'checked' : '' }}>
                                                <label class="form-check-label text-xs" for="f_show_qr">Tampilkan QR (Kanan Atas)</label>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label text-xs mb-1">Upload Background Template (JPG/PNG/WEBP, maks 4MB)</label>
                                            <input type="file" name="background_image" id="f_bg_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                            <small class="text-xxs text-muted">Disarankan rasio A4 Landscape (mis. 3508 x 2480 px atau 1600 x 1131 px).</small>
                                            @if ($template->background_image_path)
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" name="remove_background" value="1" id="remove_background">
                                                    <label class="form-check-label text-xxs text-danger" for="remove_background">Hapus background tersimpan</label>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="mb-1">
                                            <label class="form-label text-xs mb-1">Upload Logo Kustom (JPG/PNG/WEBP, maks 2MB)</label>
                                            <input type="file" name="logo_image" id="f_logo_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                            @if ($template->logo_path)
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                                                    <label class="form-check-label text-xxs text-danger" for="remove_logo">Kembalikan ke logo default UNTAD</label>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                                    <button type="submit" class="btn btn-primary btn-sm mb-0 flex-grow-1">
                                        <i class="fa fa-save me-1"></i> Simpan Template
                                    </button>
                                    <a href="{{ route('sertifikat.template.preview', $selectedActivity) }}" target="_blank" class="btn btn-info btn-sm mb-0">
                                        <i class="fa fa-external-link-alt me-1"></i> Pratinjau Penuh
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                    @if ($template->exists)
                        <form action="{{ route('sertifikat.template.reset', $selectedActivity) }}" method="POST" class="mt-2"
                            onsubmit="return confirm('Reset template & isi sertifikat kegiatan ini kembali ke default?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-xs w-100 mb-0">
                                <i class="fa fa-undo me-1"></i> Reset ke Template Default
                            </button>
                        </form>
                    @endif
                </div>

                <!-- Kolom Kanan: Live Preview A4 Landscape -->
                <div class="col-xl-7">
                    <div class="card h-100">
                        <div class="card-header pb-2 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0"><i class="fa fa-eye text-success me-1"></i> Live Preview (A4 Landscape)</h6>
                                <small class="text-muted">QR verifikasi berada di pojok kanan atas; tanda tangan 2 atau 3 kolom di bawah.</small>
                            </div>
                            <span class="badge bg-gradient-secondary text-xxs" id="pvThemeBadge">{{ strtoupper($template->theme) }}</span>
                        </div>
                        <div class="card-body d-flex align-items-center justify-content-center bg-light">
                            <div id="liveCertPreview" class="w-100 position-relative shadow"
                                style="aspect-ratio: 297 / 210; background: #fff; overflow: hidden; border-radius: 6px;">
                                <img id="pvBgImg" src="{{ $template->backgroundUrl() ?? '' }}" alt=""
                                    style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;{{ $template->backgroundUrl() ? '' : 'display:none;' }}">

                                <div id="pvStripe" style="position:absolute;left:0;top:0;bottom:0;width:8%;z-index:1;display:none;"></div>

                                <div id="pvOuter" style="position:relative;z-index:2;width:100%;height:100%;padding:4%;box-sizing:border-box;">
                                    <div id="pvInner" style="position:relative;width:100%;height:100%;display:flex;flex-direction:column;justify-content:space-between;text-align:center;padding:3.5% 5%;box-sizing:border-box;">
                                        <!-- QR Pojok Kanan Atas -->
                                        <div id="pvQrBox" style="position:absolute;top:5%;right:4%;z-index:5;background:rgba(255,255,255,0.92);border:1px solid #cbd5e1;border-radius:4px;padding:3px 4px;width:58px;text-align:center;">
                                            <div style="width:38px;height:38px;margin:0 auto 2px;border:1px solid #cbd5e1;background:#f8fafc;display:flex;align-items:center;justify-content:center;font-size:8px;font-weight:700;color:#475569;">
                                                QR
                                            </div>
                                            <div id="pvQrTitle" style="font-size:6px;font-weight:700;color:#0f172a;line-height:1.15;"></div>
                                            <div id="pvQrNote" style="font-size:5.5px;color:#475569;line-height:1.15;"></div>
                                        </div>

                                        <div>
                                            <img id="pvLogo" src="{{ $template->logoUrl() }}" alt="Logo"
                                                style="height:32px;margin-bottom:4px;{{ $template->show_logo ? '' : 'display:none;' }}">
                                            <div id="pvInstitution" style="font-size:10px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;"></div>
                                            <div id="pvTitle" style="font-size:24px;font-weight:700;letter-spacing:4px;line-height:1.15;margin-top:4px;"></div>
                                            <div id="pvNumber" style="font-size:9px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;margin-top:2px;"></div>
                                        </div>

                                        <div>
                                            <div id="pvIntro" style="font-size:9px;color:#64748b;"></div>
                                            <div id="pvName" style="font-size:21px;font-weight:700;display:inline-block;padding:0 16px 3px;margin:4px 0;">
                                                {nama}
                                            </div>
                                            <div style="font-size:9px;color:#334155;font-weight:600;">
                                                NIM: {nim} | {prodi} ({fakultas})
                                            </div>
                                            <div id="pvBody" style="font-size:10px;color:#334155;line-height:1.5;max-width:88%;margin:6px auto 0;">{isi}</div>
                                        </div>

                                        <!-- Blok Tanda Tangan (2 atau 3 kolom) -->
                                        <div>
                                            <div id="pvCityDate" style="font-size:8px;color:#334155;margin-bottom:4px;"></div>
                                            <div class="d-flex justify-content-around align-items-end gap-2">
                                                @foreach ($signerSlots as $idx => $slot)
                                                    <div class="pv-signer-col" id="pvSignerCol{{ $idx }}"
                                                        style="flex:1;text-align:center;font-size:8px;color:#334155;{{ $idx >= $currentSignerCount ? 'display:none;' : '' }}">
                                                        <div id="pvSignerTitle{{ $idx }}" style="font-weight:600;min-height:11px;"></div>
                                                        <div style="height:24px;display:flex;align-items:flex-end;justify-content:center;">
                                                            <img id="pvSigImg{{ $idx }}" src="{{ $slot['image_url'] ?? '' }}" alt=""
                                                                style="max-height:22px;max-width:90px;object-fit:contain;{{ ! empty($slot['image_url']) ? '' : 'display:none;' }}">
                                                        </div>
                                                        <div class="pv-sig-line" style="width:78%;max-width:120px;border-top:1.5px solid #123456;margin:2px auto 3px;"></div>
                                                        <div id="pvSignerName{{ $idx }}" style="font-weight:700;"></div>
                                                        <div id="pvSignerNip{{ $idx }}" style="font-size:6.8px;color:#475569;"></div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    @php
        $sampleMaxSessions = $selectedActivity
            ? min(max((int) $selectedActivity->max_sessions, 1), 4)
            : 4;
        $sampleActivityName = $selectedActivity?->name ?? 'Kegiatan Kemahasiswaan';
        $sampleDateRange = $selectedActivity
            ? \App\Models\CertificateTemplate::formatActivityDateRange($selectedActivity)
            : '22 Desember 2026';
        $sampleLocation = $selectedActivity?->location ?: 'Universitas Tadulako';
        $sampleSessions = "{$sampleMaxSessions} dari {$sampleMaxSessions} sesi";
        $sampleIssuedDate = now()->translatedFormat('d F Y');
        $sampleActivitySlug = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($selectedActivity?->slug ?? 'KEGIATAN')), 0, 12));
        $sampleActivityYear = $selectedActivity?->start_date?->format('Y') ?? now()->format('Y');
    @endphp
    <script>
        const sampleActivityName = @json($sampleActivityName);
        const sampleActivitySlug = @json($sampleActivitySlug);
        const sampleActivityYear = @json($sampleActivityYear);
        const sampleDateRange = @json($sampleDateRange);
        const sampleLocation = @json($sampleLocation);
        const sampleSessions = @json($sampleSessions);
        const sampleIssuedDate = @json($sampleIssuedDate);

        function formatPreviewNumber() {
            const raw = ($('#f_num_pattern').val() || '').trim() || '{seq}/KMHS-UNTAD/{slug}/{year}';
            return raw
                .replaceAll('{seq}', '0001')
                .replaceAll('{slug}', sampleActivitySlug)
                .replaceAll('{year}', sampleActivityYear);
        }

        function insertPlaceholder(token) {
            const el = document.getElementById('f_body');
            if (!el) return;
            const start = el.selectionStart || 0;
            const end = el.selectionEnd || 0;
            el.value = el.value.slice(0, start) + token + el.value.slice(end);
            el.focus();
            el.setSelectionRange(start + token.length, start + token.length);
            updateLivePreview();
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function updateSignerVisibility() {
            const count = parseInt($('#f_signer_count').val(), 10) || 2;
            for (let i = 0; i < 3; i++) {
                const active = i < count;
                $('#signerCard' + i).toggle(active);
                $('#pvSignerCol' + i).toggle(active);
                $('.signer-required-' + i).prop('required', active);
            }
        }

        function updateLivePreview() {
            if (!document.getElementById('liveCertPreview')) return;

            const theme = $('input[name="theme"]:checked').val() || 'classic';
            const primary = $('#f_primary').val() || '#123456';
            const accent = $('#f_accent').val() || '#c99d3b';
            const roleLabel = $('#f_role').val() || 'PESERTA';
            const showLogo = $('#f_show_logo').is(':checked');
            const showQr = $('#f_show_qr').is(':checked');

            $('#pvThemeBadge').text(theme.toUpperCase());

            const outer = document.getElementById('pvOuter');
            const inner = document.getElementById('pvInner');
            const stripe = document.getElementById('pvStripe');
            const box = document.getElementById('liveCertPreview');

            box.style.background = theme === 'formal' ? '#fdfaf3' : '#ffffff';
            stripe.style.display = theme === 'modern' ? 'block' : 'none';
            stripe.style.background = `linear-gradient(180deg, ${primary}, ${accent})`;
            stripe.style.borderRight = `3px solid ${accent}`;

            if (theme === 'classic') {
                outer.style.padding = '3.5%';
                inner.style.border = `4px solid ${primary}`;
                inner.style.outline = `1.5px solid ${accent}`;
                inner.style.outlineOffset = '-7px';
                outer.style.paddingLeft = '3.5%';
            } else if (theme === 'modern') {
                outer.style.padding = '4%';
                outer.style.paddingLeft = '12%';
                inner.style.border = 'none';
                inner.style.outline = 'none';
            } else if (theme === 'formal') {
                outer.style.padding = '4%';
                inner.style.border = `3px double ${primary}`;
                inner.style.outline = `2px solid ${accent}`;
                inner.style.outlineOffset = '4px';
                outer.style.paddingLeft = '4%';
            } else {
                outer.style.padding = '4%';
                outer.style.paddingLeft = '4%';
                inner.style.border = '1px dashed rgba(100,116,139,0.35)';
                inner.style.outline = 'none';
            }

            $('#pvLogo').toggle(showLogo);
            $('#pvQrBox').toggle(showQr);

            const previewNumber = formatPreviewNumber();
            $('#pvInstitution').text($('#f_institution').val()).css('color', primary);
            $('#pvTitle').text($('#f_title').val()).css('color', primary);
            $('#pvNumber').text(($('#f_num_prefix').val() ? $('#f_num_prefix').val() + ' ' : '') + previewNumber).css('color', accent);
            $('#pvIntro').text($('#f_intro').val());
            $('#pvName').css({ color: primary, borderBottom: `2px solid ${accent}` });
            $('.pv-sig-line').css('borderTopColor', primary);
            $('#pvCityDate').text(($('#f_city').val() || 'Palu') + ', ' + sampleIssuedDate);
            $('#pvQrTitle').text($('#f_qr_title').val() || 'Verifikasi Keaslian').css('color', primary);
            $('#pvQrNote').text($('#f_qr_note').val() || 'Scan QR Code');

            for (let i = 0; i < 3; i++) {
                $('#pvSignerTitle' + i).text($('#f_signer_title_' + i).val());
                $('#pvSignerName' + i).text($('#f_signer_name_' + i).val()).css('color', primary);
                $('#pvSignerNip' + i).text($('#f_signer_nip_' + i).val());
            }

            let body = escapeHtml($('#f_body').val() || '');
            const map = {
                '{nama}': '<strong>{nama}</strong>',
                '{nim}': '<strong>{nim}</strong>',
                '{prodi}': '{prodi}',
                '{fakultas}': '{fakultas}',
                '{ruangan}': '{ruangan}',
                '{kegiatan}': '<strong>' + escapeHtml(sampleActivityName) + '</strong>',
                '{peran}': '<strong>' + escapeHtml(roleLabel) + '</strong>',
                '{tanggal}': '<strong>' + escapeHtml(sampleDateRange) + '</strong>',
                '{lokasi}': '<strong>' + escapeHtml(sampleLocation) + '</strong>',
                '{sesi_hadir}': '<strong>' + escapeHtml(sampleSessions) + '</strong>',
                '{nomor}': escapeHtml(previewNumber),
                '{tanggal_terbit}': escapeHtml(sampleIssuedDate),
            };
            Object.entries(map).forEach(([k, v]) => {
                body = body.split(k).join(v);
            });
            $('#pvBody').html(body.replace(/\n/g, '<br>'));
        }

        function bindImagePreview(inputSelector, imgSelector) {
            $(inputSelector).on('change', function () {
                const file = this.files && this.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = function (e) {
                    $(imgSelector).attr('src', e.target.result).show();
                };
                reader.readAsDataURL(file);
            });
        }

        $(document).ready(function () {
            $('#templateForm input, #templateForm textarea, #templateForm select').on('input change', function () {
                updateSignerVisibility();
                updateLivePreview();
            });

            $('input[name="theme"]').on('change', function () {
                $('.theme-option').removeClass('border-primary bg-light');
                $(this).closest('.theme-option').addClass('border-primary bg-light');
                $('#f_primary').val($(this).data('primary'));
                $('#f_accent').val($(this).data('accent'));
                updateLivePreview();
            });

            bindImagePreview('#f_bg_file', '#pvBgImg');
            bindImagePreview('#f_logo_file', '#pvLogo');
            bindImagePreview('#f_sig_file_0', '#pvSigImg0');
            bindImagePreview('#f_sig_file_1', '#pvSigImg1');
            bindImagePreview('#f_sig_file_2', '#pvSigImg2');

            updateSignerVisibility();
            updateLivePreview();
        });
    </script>
@endpush
