<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\MasterStudent;
use App\Models\Room;
use App\Models\Student;

class StudentDataMatcher
{
    public function __construct(private readonly RoomAssignmentService $roomAssignment) {}
    public function normalizeNim(?string $nim): string
    {
        return strtoupper(trim((string) $nim));
    }

    public function normalizeName(?string $name): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim((string) $name));

        return mb_strtolower((string) $collapsed, 'UTF-8');
    }

    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '' || $digits === null) {
            return '';
        }

        // Samakan format nomor HP Indonesia (+628xxx / 628xxx / 8xxx -> 08xxx)
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (! str_starts_with($digits, '0')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    /**
     * Cocokkan NIM, Nama, dan Nomor HP terhadap tabel master_students.
     *
     * @return array{
     *     matched: bool,
     *     status: 'matched'|'mismatch'|'not_found',
     *     master: ?MasterStudent,
     *     mismatched_fields: list<string>,
     *     notes: string
     * }
     */
    public function match(string $nim, string $name, ?string $phone, ?int $activityId = null): array
    {
        $normalizedNim = $this->normalizeNim($nim);
        $targetActivityId = $activityId ?? Activity::active()->latest('id')->value('id');

        $master = MasterStudent::where('nim', $normalizedNim)
            ->when($targetActivityId, fn ($q) => $q->where('activity_id', $targetActivityId))
            ->first();

        if (! $master) {
            return [
                'matched' => false,
                'status' => 'not_found',
                'master' => null,
                'mismatched_fields' => ['nim'],
                'notes' => $targetActivityId
                    ? 'NIM tidak ditemukan pada data master resmi kegiatan ini.'
                    : 'NIM tidak ditemukan pada data master resmi mahasiswa.',
            ];
        }

        $mismatches = [];

        if ($this->normalizeName($name) !== $this->normalizeName($master->name)) {
            $mismatches[] = 'Nama';
        }

        $inputPhone = $this->normalizePhone($phone);
        $masterPhone = $this->normalizePhone($master->phone);
        if ($inputPhone === '' || $masterPhone === '' || $inputPhone !== $masterPhone) {
            $mismatches[] = 'Nomor HP';
        }

        if (! empty($mismatches)) {
            return [
                'matched' => false,
                'status' => 'mismatch',
                'master' => $master,
                'mismatched_fields' => $mismatches,
                'notes' => implode(' dan ', $mismatches) . ' tidak sesuai dengan data master resmi.',
            ];
        }

        return [
            'matched' => true,
            'status' => 'matched',
            'master' => $master,
            'mismatched_fields' => [],
            'notes' => 'Data NIM, Nama, dan Nomor HP cocok dengan data master resmi.',
        ];
    }

    /**
     * Terapkan hasil matching ke model Student (dan sinkronkan penempatan ruangan/fakultas/prodi bila cocok).
     */
    public function verifyAndSyncStudent(Student $student, ?int $activityId = null): array
    {
        $targetActivityId = $activityId ?? Activity::active()->latest('id')->value('id');
        $result = $this->match($student->nim, $student->name, $student->phone, $targetActivityId);

        $update = [
            'is_verified' => $result['matched'],
            'verification_status' => $result['status'],
            'verification_notes' => $result['notes'],
            'verified_at' => $result['matched'] ? now() : null,
        ];

        if ($result['matched'] && $result['master']) {
            $master = $result['master'];
            if (! $student->faculty_id && $master->faculty_id) {
                $update['faculty_id'] = $master->faculty_id;
            }
            if (! $student->study_program_id && $master->study_program_id) {
                $update['study_program_id'] = $master->study_program_id;
            }
            if ($master->scheduled_date) {
                $update['scheduled_date'] = $master->scheduled_date;
            }

            // Cek ruangan dari Data Master: jika masih ada kuota (atau memang ruangan mahasiswa saat ini), pakai;
            // jika kosong atau sudah penuh, otomatis tempatkan berdasarkan akhiran NIM (atau G11 Online untuk PSDKU saat PKKMB) & sisa kuota!
            $resolvedFacId = $update['faculty_id'] ?? $student->faculty_id;
            $resolvedProdiId = $update['study_program_id'] ?? $student->study_program_id;
            $assignedRoomId = $student->room_id;
            if ($master->room_id) {
                $masterRoom = Room::find($master->room_id);
                if ($masterRoom && (! $masterRoom->isFull($student->id) || (int) $student->room_id === (int) $masterRoom->id)) {
                    $assignedRoomId = $masterRoom->id;
                } else {
                    $activeActivity = Activity::active()->latest('id')->first();
                    $autoRoom = $this->roomAssignment->assignRoomForNim($student->nim, $activeActivity?->id, $student->id, $resolvedFacId, $resolvedProdiId);
                    $assignedRoomId = $autoRoom?->id ?? $assignedRoomId;
                }
            } elseif (! $student->room_id) {
                $activeActivity = Activity::active()->latest('id')->first();
                $autoRoom = $this->roomAssignment->assignRoomForNim($student->nim, $activeActivity?->id, $student->id, $resolvedFacId, $resolvedProdiId);
                $assignedRoomId = $autoRoom?->id;
            }

            if ($assignedRoomId) {
                $update['room_id'] = $assignedRoomId;
            }
        }

        $student->update($update);

        if (! empty($update['room_id']) && $student->user) {
            $student->user->update(['room_id' => $update['room_id']]);
        }

        return $result;
    }
}
