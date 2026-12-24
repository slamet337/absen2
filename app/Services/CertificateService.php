<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Certificate;
use App\Models\Student;
use Illuminate\Support\Str;

class CertificateService
{
    /**
     * Daftar nomor sesi wajib untuk suatu kegiatan (maks 4 sesi).
     *
     * @return list<int>
     */
    public function requiredSessionNumbers(Activity $activity): array
    {
        $maxSessions = min(max((int) $activity->max_sessions, 1), AttendanceSession::MAX_SESSIONS_LIMIT);

        $defined = AttendanceSession::where('activity_id', $activity->id)
            ->where('session_number', '<=', $maxSessions)
            ->orderBy('session_number')
            ->pluck('session_number')
            ->map(fn ($n) => (int) $n)
            ->values()
            ->all();

        if (! empty($defined)) {
            return $defined;
        }

        return range(1, $maxSessions);
    }

    /**
     * Hitung progres kehadiran 'hadir' mahasiswa pada kegiatan tertentu.
     *
     * @return array{
     *     eligible: bool,
     *     completed_count: int,
     *     required_count: int,
     *     completed_sessions: list<int>,
     *     missing_sessions: list<int>
     * }
     */
    public function checkEligibility(Student $student, Activity $activity): array
    {
        $requiredSessions = $this->requiredSessionNumbers($activity);

        $completedSessions = Attendance::where('student_id', $student->id)
            ->where('activity_id', $activity->id)
            ->where('status', Attendance::STATUS_HADIR)
            ->whereIn('session_number', $requiredSessions)
            ->distinct()
            ->orderBy('session_number')
            ->pluck('session_number')
            ->map(fn ($n) => (int) $n)
            ->values()
            ->all();

        $missingSessions = array_values(array_diff($requiredSessions, $completedSessions));

        return [
            'eligible' => count($requiredSessions) > 0 && empty($missingSessions),
            'completed_count' => count($completedSessions),
            'required_count' => count($requiredSessions),
            'completed_sessions' => $completedSessions,
            'missing_sessions' => $missingSessions,
        ];
    }

    /**
     * Terbitkan (atau ambil) sertifikat hanya jika kehadiran mahasiswa lengkap.
     */
    public function issueIfEligible(Student $student, Activity $activity): ?Certificate
    {
        $status = $this->checkEligibility($student, $activity);
        if (! $status['eligible']) {
            return null;
        }

        $existing = Certificate::where('student_id', $student->id)
            ->where('activity_id', $activity->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $seq = Certificate::where('activity_id', $activity->id)->count() + 1;
        $year = $activity->start_date?->format('Y') ?? now()->format('Y');
        $certNumber = sprintf(
            '%04d/KMHS-UNTAD/%s/%s',
            $seq,
            strtoupper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $activity->slug), 12, '')),
            $year
        );

        // Pastikan unik jika pernah ada penghapusan
        while (Certificate::where('certificate_number', $certNumber)->exists()) {
            $seq++;
            $certNumber = sprintf(
                '%04d/KMHS-UNTAD/%s/%s',
                $seq,
                strtoupper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $activity->slug), 12, '')),
                $year
            );
        }

        return Certificate::create([
            'student_id' => $student->id,
            'activity_id' => $activity->id,
            'certificate_number' => $certNumber,
            'verification_token' => (string) Str::uuid(),
            'issued_at' => now(),
        ]);
    }
}
