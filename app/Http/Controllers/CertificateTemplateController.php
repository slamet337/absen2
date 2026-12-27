<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Faculty;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateTemplateController extends Controller
{
    public function __construct(private readonly QrCodeService $qrCodeService) {}

    public function index(Request $request): View
    {
        $activities = Activity::orderByDesc('is_active')->orderByDesc('id')->get();
        $selectedActivity = $request->filled('activity_id')
            ? $activities->firstWhere('id', $request->integer('activity_id'))
            : ($activities->firstWhere('is_active', true) ?? $activities->first());

        $template = $selectedActivity
            ? CertificateTemplate::forActivity($selectedActivity)
            : new CertificateTemplate(CertificateTemplate::defaults());

        return view('certificates.template', [
            'title' => 'Template Sertifikat',
            'activities' => $activities,
            'selectedActivity' => $selectedActivity,
            'template' => $template,
            'themes' => CertificateTemplate::availableThemes(),
            'placeholders' => CertificateTemplate::placeholders(),
        ]);
    }

    public function update(Request $request, Activity $activity): RedirectResponse
    {
        $themes = array_keys(CertificateTemplate::availableThemes());

        $rules = [
            'theme' => ['required', Rule::in($themes)],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'show_logo' => ['nullable', 'boolean'],
            'show_qr' => ['nullable', 'boolean'],
            'signer_count' => ['required', 'integer', 'min:' . CertificateTemplate::MIN_SIGNERS, 'max:' . CertificateTemplate::MAX_SIGNERS],
            'signers' => ['required', 'array', 'min:' . CertificateTemplate::MIN_SIGNERS, 'max:' . CertificateTemplate::MAX_SIGNERS],
            'institution_name' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:120'],
            'number_prefix' => ['nullable', 'string', 'max:60'],
            'number_pattern' => ['nullable', 'string', 'max:120'],
            'intro_text' => ['required', 'string', 'max:255'],
            'role_label' => ['required', 'string', 'max:80'],
            'body_text' => ['required', 'string', 'max:2000'],
            'sign_city' => ['required', 'string', 'max:80'],
            'qr_title' => ['nullable', 'string', 'max:80'],
            'qr_note' => ['nullable', 'string', 'max:180'],
            'background_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'logo_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_background' => ['nullable', 'boolean'],
            'remove_logo' => ['nullable', 'boolean'],
            'signature_images' => ['nullable', 'array'],
            'signature_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_signatures' => ['nullable', 'array'],
        ];

        $requestedSignerCount = (int) $request->input('signer_count', CertificateTemplate::MIN_SIGNERS);
        for ($i = 0; $i < CertificateTemplate::MAX_SIGNERS; $i++) {
            $isRequired = $i < $requestedSignerCount;
            $rules["signers.{$i}.title"] = [$isRequired ? 'required' : 'nullable', 'string', 'max:255'];
            $rules["signers.{$i}.name"] = [$isRequired ? 'required' : 'nullable', 'string', 'max:255'];
            $rules["signers.{$i}.nip"] = ['nullable', 'string', 'max:80'];
        }

        $validated = $request->validate($rules, [
            'signer_count.min' => 'Jumlah tanda tangan minimal 2 penandatangan.',
            'signer_count.max' => 'Jumlah tanda tangan maksimal 3 penandatangan.',
            'signers.min' => 'Minimal harus mengisi 2 penandatangan.',
            'signers.max' => 'Maksimal hanya 3 penandatangan.',
            'primary_color.regex' => 'Warna utama harus format hex (contoh: #123456).',
            'accent_color.regex' => 'Warna aksen harus format hex (contoh: #c99d3b).',
            'background_image.max' => 'Ukuran gambar background maksimal 4 MB.',
            'logo_image.max' => 'Ukuran file logo maksimal 2 MB.',
            'signature_images.*.max' => 'Ukuran gambar tanda tangan maksimal 2 MB.',
        ]);

        $template = CertificateTemplate::firstOrNew(['activity_id' => $activity->id]);
        $existingSlots = $template->exists ? $template->signerSlots(true) : CertificateTemplate::defaultSigners();
        $defaultSlots = CertificateTemplate::defaultSigners();
        $signerCount = max(CertificateTemplate::MIN_SIGNERS, min(CertificateTemplate::MAX_SIGNERS, (int) $validated['signer_count']));

        $savedSigners = [];
        for ($i = 0; $i < CertificateTemplate::MAX_SIGNERS; $i++) {
            $inputRow = $validated['signers'][$i] ?? [];
            $existingPath = $existingSlots[$i]['image_path'] ?? null;
            $newPath = $existingPath;

            if ($request->hasFile("signature_images.{$i}")) {
                if ($existingPath && Storage::disk('public')->exists($existingPath)) {
                    Storage::disk('public')->delete($existingPath);
                }
                $newPath = $request->file("signature_images.{$i}")->store('certificates/signatures', 'public');
            } elseif (! empty($request->input("remove_signatures.{$i}"))) {
                if ($existingPath && Storage::disk('public')->exists($existingPath)) {
                    Storage::disk('public')->delete($existingPath);
                }
                $newPath = null;
            }

            $title = trim((string) ($inputRow['title'] ?? ''));
            $name = trim((string) ($inputRow['name'] ?? ''));
            $nip = trim((string) ($inputRow['nip'] ?? ''));

            $savedSigners[] = [
                'title' => $title !== '' ? $title : $defaultSlots[$i]['title'],
                'name' => $name !== '' ? $name : $defaultSlots[$i]['name'],
                'nip' => $nip !== '' ? $nip : null,
                'image_path' => $newPath,
            ];
        }

        $data = [
            'theme' => $validated['theme'],
            'primary_color' => strtoupper($validated['primary_color']),
            'accent_color' => strtoupper($validated['accent_color']),
            'show_logo' => $request->boolean('show_logo'),
            'show_qr' => $request->boolean('show_qr'),
            'signer_count' => $signerCount,
            'signers' => $savedSigners,
            'institution_name' => $validated['institution_name'],
            'title' => $validated['title'],
            'number_prefix' => $validated['number_prefix'] ?? '',
            'number_pattern' => trim((string) ($validated['number_pattern'] ?? '')) ?: '{seq}/KMHS-UNTAD/{slug}/{year}',
            'intro_text' => $validated['intro_text'],
            'role_label' => $validated['role_label'],
            'body_text' => $validated['body_text'],
            'sign_city' => $validated['sign_city'],
            // Sinkronisasi kolom legacy dari penandatangan pertama
            'signer_title' => $savedSigners[0]['title'],
            'signer_name' => $savedSigners[0]['name'],
            'signer_nip' => $savedSigners[0]['nip'],
            'signature_image_path' => $savedSigners[0]['image_path'],
            'qr_title' => $validated['qr_title'] ?? 'Verifikasi Keaslian',
            'qr_note' => $validated['qr_note'] ?? 'Scan QR Code untuk memeriksa validitas sertifikat.',
        ];

        $data['background_image_path'] = $this->handleImageUpload(
            $request,
            'background_image',
            'remove_background',
            $template->background_image_path,
            'certificates/backgrounds'
        );

        $data['logo_path'] = $this->handleImageUpload(
            $request,
            'logo_image',
            'remove_logo',
            $template->logo_path,
            'certificates/logos'
        );

        $template->fill($data);
        $template->activity_id = $activity->id;
        $template->save();

        // Sinkronkan seluruh nomor sertifikat yang sudah terbit agar langsung berubah di akun mahasiswa
        $updatedCount = $this->syncIssuedCertificateNumbers($activity, $template);

        $infoText = $updatedCount > 0
            ? "Template & isi sertifikat untuk kegiatan {$activity->name} berhasil diperbarui ({$updatedCount} nomor sertifikat mahasiswa ikut disinkronkan)."
            : "Template & isi sertifikat untuk kegiatan {$activity->name} berhasil diperbarui.";

        return redirect()
            ->route('sertifikat.template.index', ['activity_id' => $activity->id])
            ->with('swal', [
                'title' => 'Template Disimpan!',
                'text' => $infoText,
                'icon' => 'success',
            ]);
    }

    public function reset(Activity $activity): RedirectResponse
    {
        $existing = CertificateTemplate::where('activity_id', $activity->id)->first();
        if ($existing) {
            foreach (['background_image_path', 'logo_path', 'signature_image_path'] as $col) {
                if ($existing->$col && Storage::disk('public')->exists($existing->$col)) {
                    Storage::disk('public')->delete($existing->$col);
                }
            }

            if (is_array($existing->signers)) {
                foreach ($existing->signers as $signer) {
                    $imgPath = $signer['image_path'] ?? null;
                    if ($imgPath && Storage::disk('public')->exists($imgPath)) {
                        Storage::disk('public')->delete($imgPath);
                    }
                }
            }

            $existing->delete();
        }

        // Sinkronkan nomor sertifikat yang sudah terbit ke format default
        $defaultTemplate = new CertificateTemplate(CertificateTemplate::defaults($activity->id));
        $this->syncIssuedCertificateNumbers($activity, $defaultTemplate);

        return redirect()
            ->route('sertifikat.template.index', ['activity_id' => $activity->id])
            ->with('swal', [
                'title' => 'Template Direset',
                'text' => "Template sertifikat {$activity->name} dikembalikan ke pengaturan bawaan.",
                'icon' => 'info',
            ]);
    }

    /**
     * Perbarui seluruh certificate_number yang sudah terbit pada kegiatan ini
     * sesuai format nomor terbaru (2-pass di dalam transaksi agar bebas bentrok UNIQUE).
     */
    private function syncIssuedCertificateNumbers(Activity $activity, CertificateTemplate $template): int
    {
        $certificates = Certificate::where('activity_id', $activity->id)
            ->orderBy('id')
            ->get();

        if ($certificates->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($certificates, $activity, $template) {
            // Pass 1: nomor sementara unik agar tidak bentrok constraint UNIQUE
            foreach ($certificates as $cert) {
                $cert->update([
                    'certificate_number' => 'TMP-' . $cert->id . '-' . Str::random(10),
                ]);
            }

            // Pass 2: terapkan nomor baru berurutan sesuai template terbaru
            foreach ($certificates as $index => $cert) {
                $cert->update([
                    'certificate_number' => $template->formatCertificateNumber($activity, $index + 1),
                ]);
            }
        });

        return $certificates->count();
    }

    public function preview(Request $request, Activity $activity): View
    {
        $template = CertificateTemplate::forActivity($activity);

        $sampleFaculty = new Faculty(['name' => 'Fakultas Teknik']);
        $sampleProdi = new StudyProgram(['name' => 'Teknik Informatika']);
        $sampleRoom = new Room(['code' => 'G1Z1A']);

        $sampleStudent = new Student([
            'nim' => 'F5512510001',
            'name' => 'NAMA CONTOH MAHASISWA',
        ]);
        $sampleStudent->setRelation('faculty', $sampleFaculty);
        $sampleStudent->setRelation('studyProgram', $sampleProdi);
        $sampleStudent->setRelation('room', $sampleRoom);

        $maxSessions = max(1, min((int) $activity->max_sessions, 4));
        $eligibility = [
            'eligible' => true,
            'completed_count' => $maxSessions,
            'required_count' => $maxSessions,
            'completed_sessions' => range(1, $maxSessions),
            'missing_sessions' => [],
        ];

        $sampleNumber = $template->formatCertificateNumber($activity, 1);

        $sampleCertificate = new Certificate([
            'certificate_number' => $sampleNumber,
            'verification_token' => 'preview-token',
            'issued_at' => now(),
        ]);

        $replacements = $template->buildReplacements($sampleStudent, $activity, $sampleCertificate, $eligibility);
        $bodyHtml = $template->renderBodyHtml($replacements);
        $verifyUrl = url('/sertifikat/verifikasi/contoh-verifikasi');
        $qrCode = $this->qrCodeService->generateDataUri($verifyUrl, 160);

        return view('certificates.print', [
            'template' => $template,
            'certificate' => $sampleCertificate,
            'student' => $sampleStudent,
            'activity' => $activity,
            'eligibility' => $eligibility,
            'bodyHtml' => $bodyHtml,
            'verifyUrl' => $verifyUrl,
            'qrCode' => $qrCode,
            'isPreview' => true,
        ]);
    }

    private function handleImageUpload(
        Request $request,
        string $inputName,
        string $removeCheckbox,
        ?string $currentPath,
        string $directory
    ): ?string {
        if ($request->hasFile($inputName)) {
            if ($currentPath && Storage::disk('public')->exists($currentPath)) {
                Storage::disk('public')->delete($currentPath);
            }

            return $request->file($inputName)->store($directory, 'public');
        }

        if ($request->boolean($removeCheckbox)) {
            if ($currentPath && Storage::disk('public')->exists($currentPath)) {
                Storage::disk('public')->delete($currentPath);
            }

            return null;
        }

        return $currentPath;
    }
}
