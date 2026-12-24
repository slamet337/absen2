<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Certificate;
use App\Models\Student;
use App\Services\CertificateService;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function __construct(
        private readonly CertificateService $certificateService,
        private readonly QrCodeService $qrCodeService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activities = Activity::orderByDesc('is_active')->orderByDesc('id')->get();

        if ($user->isMahasiswa()) {
            $student = $user->student()->with(['faculty', 'studyProgram', 'room'])->firstOrFail();

            $items = $activities->map(function (Activity $activity) use ($student) {
                $eligibility = $this->certificateService->checkEligibility($student, $activity);
                $certificate = Certificate::where('student_id', $student->id)
                    ->where('activity_id', $activity->id)
                    ->first();

                return [
                    'activity' => $activity,
                    'eligibility' => $eligibility,
                    'certificate' => $certificate,
                ];
            });

            return view('certificates.index', [
                'title' => 'Sertifikat Saya',
                'isStudent' => true,
                'student' => $student,
                'items' => $items,
            ]);
        }

        $selectedActivity = $request->filled('activity_id')
            ? Activity::find($request->integer('activity_id'))
            : (Activity::active()->latest('id')->first() ?? $activities->first());

        $studentsQuery = Student::with(['faculty', 'studyProgram', 'room'])->orderBy('nim');
        if ($user->isPetugas()) {
            $studentsQuery->where('room_id', $user->room_id ?? 0);
        }

        $rows = collect();
        if ($selectedActivity) {
            $existingCertificates = Certificate::where('activity_id', $selectedActivity->id)
                ->get()
                ->keyBy('student_id');

            $rows = $studentsQuery->get()->map(function (Student $student) use ($selectedActivity, $existingCertificates) {
                $eligibility = $this->certificateService->checkEligibility($student, $selectedActivity);

                return [
                    'student' => $student,
                    'eligibility' => $eligibility,
                    'certificate' => $existingCertificates->get($student->id),
                ];
            });
        }

        return view('certificates.index', [
            'title' => 'Sertifikat Peserta',
            'isStudent' => false,
            'activities' => $activities,
            'selectedActivity' => $selectedActivity,
            'rows' => $rows,
        ]);
    }

    public function show(Request $request, Activity $activity, string $nim): View|RedirectResponse
    {
        $user = $request->user();
        $student = Student::with(['faculty', 'studyProgram', 'room'])
            ->where('nim', strtoupper($nim))
            ->firstOrFail();

        if ($user->isMahasiswa() && strtoupper($user->username) !== strtoupper($student->nim)) {
            return redirect()->route('blocked');
        }

        if ($user->isPetugas() && $student->room_id !== $user->room_id) {
            return redirect()->route('blocked');
        }

        $eligibility = $this->certificateService->checkEligibility($student, $activity);

        if (! $eligibility['eligible']) {
            $missing = implode(', ', array_map(fn ($s) => "Sesi {$s}", $eligibility['missing_sessions']));

            return redirect()->route('sertifikat.index', $user->isMahasiswa() ? [] : ['activity_id' => $activity->id])
                ->with('swal', [
                    'title' => 'Sertifikat Belum Tersedia!',
                    'text' => "Kehadiran belum lengkap ({$eligibility['completed_count']}/{$eligibility['required_count']} sesi hadir). Masih kurang: {$missing}.",
                    'icon' => 'error',
                ]);
        }

        $certificate = $this->certificateService->issueIfEligible($student, $activity);
        $verifyUrl = route('sertifikat.verify', $certificate->verification_token);
        $qrCode = $this->qrCodeService->generateDataUri($verifyUrl, 160);

        return view('certificates.print', [
            'certificate' => $certificate,
            'student' => $student,
            'activity' => $activity,
            'eligibility' => $eligibility,
            'verifyUrl' => $verifyUrl,
            'qrCode' => $qrCode,
        ]);
    }

    public function verify(string $token): View
    {
        $certificate = Certificate::with(['student.faculty', 'student.studyProgram', 'activity'])
            ->where('verification_token', $token)
            ->first();

        return view('certificates.verify', [
            'certificate' => $certificate,
        ]);
    }
}
