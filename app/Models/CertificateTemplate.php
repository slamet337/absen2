<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class CertificateTemplate extends Model
{
    public const THEME_CLASSIC = 'classic';
    public const THEME_MODERN = 'modern';
    public const THEME_FORMAL = 'formal';
    public const THEME_CUSTOM_BG = 'custom_bg';
    public const MIN_SIGNERS = 2;
    public const MAX_SIGNERS = 3;

    public const DEFAULT_BODY_TEXT = 'Atas partisipasi aktif dan kehadiran lengkap ({sesi_hadir}) sebagai {peran} dalam kegiatan {kegiatan} yang diselenggarakan pada tanggal {tanggal} di {lokasi}.';

    protected $fillable = [
        'activity_id',
        'theme',
        'primary_color',
        'accent_color',
        'background_image_path',
        'logo_path',
        'signature_image_path',
        'show_logo',
        'show_qr',
        'signer_count',
        'signers',
        'institution_name',
        'title',
        'number_prefix',
        'number_pattern',
        'intro_text',
        'role_label',
        'body_text',
        'sign_city',
        'signer_title',
        'signer_name',
        'signer_nip',
        'qr_title',
        'qr_note',
    ];

    protected function casts(): array
    {
        return [
            'show_logo' => 'boolean',
            'show_qr' => 'boolean',
            'signer_count' => 'integer',
            'signers' => 'array',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * Daftar preset tema yang tersedia.
     *
     * @return array<string, array{label: string, description: string, primary: string, accent: string}>
     */
    public static function availableThemes(): array
    {
        return [
            self::THEME_CLASSIC => [
                'label' => 'Klasik Emas',
                'description' => 'Bingkai ganda biru tua & aksen emas dengan tipografi serif elegan.',
                'primary' => '#123456',
                'accent' => '#c99d3b',
            ],
            self::THEME_MODERN => [
                'label' => 'Modern Minimalis',
                'description' => 'Tampilan bersih dengan pita aksen di sisi kiri dan garis geometris tegas.',
                'primary' => '#1e3a8a',
                'accent' => '#0ea5e9',
            ],
            self::THEME_FORMAL => [
                'label' => 'Akademik Formal',
                'description' => 'Nuansa gading/krem resmi dengan ornamen sudut klasik.',
                'primary' => '#7c2d12',
                'accent' => '#b45309',
            ],
            self::THEME_CUSTOM_BG => [
                'label' => 'Background Sendiri',
                'description' => 'Gunakan gambar desain template sendiri (JPG/PNG A4 Landscape).',
                'primary' => '#123456',
                'accent' => '#c99d3b',
            ],
        ];
    }

    /**
     * Daftar 3 slot tanda tangan bawaan.
     *
     * @return list<array{title: string, name: string, nip: ?string, image_path: ?string}>
     */
    public static function defaultSigners(): array
    {
        return [
            [
                'title' => 'Wakil Rektor Bidang Kemahasiswaan',
                'name' => 'Kemahasiswaan Universitas Tadulako',
                'nip' => null,
                'image_path' => null,
            ],
            [
                'title' => 'Ketua Panitia',
                'name' => 'Panitia Pelaksana',
                'nip' => null,
                'image_path' => null,
            ],
            [
                'title' => 'Koordinator Kegiatan',
                'name' => 'Koordinator Pelaksana',
                'nip' => null,
                'image_path' => null,
            ],
        ];
    }

    /**
     * Nilai bawaan untuk template sertifikat suatu kegiatan.
     *
     * @return array<string, mixed>
     */
    public static function defaults(?int $activityId = null): array
    {
        $defaultSigners = static::defaultSigners();

        return [
            'activity_id' => $activityId,
            'theme' => self::THEME_CLASSIC,
            'primary_color' => '#123456',
            'accent_color' => '#c99d3b',
            'background_image_path' => null,
            'logo_path' => null,
            'signature_image_path' => null,
            'show_logo' => true,
            'show_qr' => true,
            'signer_count' => self::MIN_SIGNERS,
            'signers' => array_slice($defaultSigners, 0, self::MIN_SIGNERS),
            'institution_name' => 'Kemahasiswaan Universitas Tadulako',
            'title' => 'SERTIFIKAT',
            'number_prefix' => 'Nomor:',
            'number_pattern' => '{seq}/KMHS-UNTAD/{slug}/{year}',
            'intro_text' => 'Diberikan kepada:',
            'role_label' => 'PESERTA',
            'body_text' => self::DEFAULT_BODY_TEXT,
            'sign_city' => 'Palu',
            'signer_title' => $defaultSigners[0]['title'],
            'signer_name' => $defaultSigners[0]['name'],
            'signer_nip' => null,
            'qr_title' => 'Verifikasi Keaslian',
            'qr_note' => 'Scan QR Code untuk memeriksa validitas sertifikat.',
        ];
    }

    /**
     * Jumlah penandatangan aktif (dijamin antara 2 dan 3).
     */
    public function resolvedSignerCount(): int
    {
        $count = (int) ($this->signer_count ?: self::MIN_SIGNERS);

        return max(self::MIN_SIGNERS, min(self::MAX_SIGNERS, $count));
    }

    /**
     * Ambil array seluruh slot tanda tangan (3 slot untuk editor form, atau sesuai signer_count untuk cetak).
     *
     * @return list<array{title: string, name: string, nip: ?string, image_path: ?string, image_url: ?string}>
     */
    public function signerSlots(bool $includeAllThree = false): array
    {
        $defaults = static::defaultSigners();
        $saved = is_array($this->signers) ? array_values($this->signers) : [];

        // Kompatibilitas dengan data template lama yang hanya memakai signer_title / signer_name
        if (empty($saved) && ($this->signer_title || $this->signer_name || $this->signature_image_path)) {
            $saved[0] = [
                'title' => $this->signer_title ?: $defaults[0]['title'],
                'name' => $this->signer_name ?: $defaults[0]['name'],
                'nip' => $this->signer_nip,
                'image_path' => $this->signature_image_path,
            ];
        }

        $total = $includeAllThree ? self::MAX_SIGNERS : $this->resolvedSignerCount();
        $result = [];

        for ($i = 0; $i < $total; $i++) {
            $row = $saved[$i] ?? [];
            $path = ! empty($row['image_path']) ? (string) $row['image_path'] : null;

            $result[] = [
                'title' => (string) ($row['title'] ?? $defaults[$i]['title']),
                'name' => (string) ($row['name'] ?? $defaults[$i]['name']),
                'nip' => isset($row['nip']) && trim((string) $row['nip']) !== '' ? trim((string) $row['nip']) : null,
                'image_path' => $path,
                'image_url' => ($path && Storage::disk('public')->exists($path)) ? asset('storage/' . $path) : null,
            ];
        }

        return $result;
    }

    /**
     * Ambil template tersimpan untuk kegiatan tertentu, atau instance default (tanpa menyimpan ke DB).
     */
    public static function forActivity(Activity $activity): self
    {
        $existing = static::where('activity_id', $activity->id)->first();
        if ($existing) {
            return $existing;
        }

        return new static(static::defaults($activity->id));
    }

    /**
     * Daftar placeholder dinamis yang bisa digunakan pada isi sertifikat.
     *
     * @return array<string, string>
     */
    public static function placeholders(): array
    {
        return [
            '{nama}' => 'Nama lengkap mahasiswa',
            '{nim}' => 'NIM mahasiswa',
            '{prodi}' => 'Program studi mahasiswa',
            '{fakultas}' => 'Fakultas mahasiswa',
            '{ruangan}' => 'Kode ruangan mahasiswa',
            '{kegiatan}' => 'Nama kegiatan',
            '{peran}' => 'Label peran (mis. PESERTA)',
            '{tanggal}' => 'Rentang tanggal kegiatan',
            '{lokasi}' => 'Lokasi kegiatan (+ gugus ruangan)',
            '{sesi_hadir}' => 'Ringkasan kehadiran (mis. 4 dari 4 sesi)',
            '{nomor}' => 'Nomor sertifikat',
            '{tanggal_terbit}' => 'Tanggal terbit sertifikat',
        ];
    }

    public function logoUrl(): string
    {
        if ($this->logo_path && Storage::disk('public')->exists($this->logo_path)) {
            return asset('storage/' . $this->logo_path);
        }

        return asset('assets/img/logo.png');
    }

    public function backgroundUrl(): ?string
    {
        if ($this->background_image_path && Storage::disk('public')->exists($this->background_image_path)) {
            return asset('storage/' . $this->background_image_path);
        }

        return null;
    }

    public function signatureUrl(): ?string
    {
        if ($this->signature_image_path && Storage::disk('public')->exists($this->signature_image_path)) {
            return asset('storage/' . $this->signature_image_path);
        }

        return null;
    }

    /**
     * Render paragraf isi sertifikat dengan substitusi placeholder yang aman (anti-XSS).
     *
     * @param  array<string, string>  $values
     */
    public function renderBodyHtml(array $values): HtmlString
    {
        $escaped = nl2br(e($this->body_text ?: self::DEFAULT_BODY_TEXT));

        $boldTokens = ['{sesi_hadir}', '{peran}', '{kegiatan}', '{tanggal}', '{lokasi}', '{nama}', '{nim}'];
        $search = [];
        $replace = [];

        foreach ($values as $token => $rawVal) {
            $safeVal = e($rawVal);
            $search[] = $token;
            $replace[] = in_array($token, $boldTokens, true)
                ? '<strong>' . $safeVal . '</strong>'
                : $safeVal;
        }

        return new HtmlString(str_replace($search, $replace, $escaped));
    }

    /**
     * Format nomor sertifikat mengikuti input Admin (mendukung token {seq}, {slug}, {year}
     * maupun contoh nomor langsung seperti 0001/KMHS-UNTAD/PRESTASI/2026).
     */
    public function formatCertificateNumber(Activity $activity, int $sequence = 1): string
    {
        $pattern = trim((string) ($this->number_pattern ?: '{seq}/KMHS-UNTAD/{slug}/{year}'));
        $slugPart = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $activity->slug), 0, 12));
        $year = $activity->start_date?->format('Y') ?? now()->format('Y');

        $formatted = str_replace(['{slug}', '{year}'], [$slugPart, $year], $pattern);

        if (str_contains($formatted, '{seq}')) {
            return str_replace('{seq}', sprintf('%04d', max(1, $sequence)), $formatted);
        }

        if (preg_match('/^(\d+)(.*)$/', $formatted, $matches)) {
            $width = strlen($matches[1]);
            $startNumber = (int) $matches[1];
            $nextNumber = $startNumber + max(0, $sequence - 1);

            return str_pad((string) $nextNumber, $width, '0', STR_PAD_LEFT) . $matches[2];
        }

        return $sequence > 1
            ? $formatted . '/' . sprintf('%04d', $sequence)
            : $formatted;
    }

    /**
     * Format tanggal kegiatan untuk substitusi placeholder {tanggal}.
     */
    public static function formatActivityDateRange(Activity $activity): string
    {
        if (! $activity->start_date) {
            return '-';
        }

        $start = $activity->start_date->translatedFormat('d F Y');
        if ($activity->end_date && ! $activity->end_date->isSameDay($activity->start_date)) {
            return $start . ' s/d ' . $activity->end_date->translatedFormat('d F Y');
        }

        return $start;
    }

    /**
     * Buat array placeholder untuk mahasiswa & sertifikat tertentu.
     *
     * @param  array{completed_count: int, required_count: int}  $eligibility
     * @return array<string, string>
     */
    public function buildReplacements(Student $student, Activity $activity, Certificate $certificate, array $eligibility): array
    {
        $locationText = $activity->location ?: 'Universitas Tadulako';
        if ($student->room?->location) {
            $locationText .= ' (' . $student->room->location->name . ')';
        }

        return [
            '{nama}' => strtoupper($student->name),
            '{nim}' => $student->nim,
            '{prodi}' => $student->studyProgram?->name ?? '-',
            '{fakultas}' => $student->faculty?->name ?? '-',
            '{ruangan}' => $student->room?->code ?? '-',
            '{kegiatan}' => $activity->name,
            '{peran}' => $this->role_label ?: 'PESERTA',
            '{tanggal}' => static::formatActivityDateRange($activity),
            '{lokasi}' => $locationText,
            '{sesi_hadir}' => "{$eligibility['completed_count']} dari {$eligibility['required_count']} sesi",
            '{nomor}' => $certificate->certificate_number,
            '{tanggal_terbit}' => $certificate->issued_at->translatedFormat('d F Y'),
        ];
    }
}
