<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Faculty;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoomAssignmentService
{
    /**
     * Cek apakah peserta berasal dari PSDKU Morowali atau PSDKU Tojo Una-Una.
     */
    public function isPsdku(string $nim, ?int $facultyId = null, ?int $studyProgramId = null): bool
    {
        $nimUpper = strtoupper(trim($nim));
        if (str_starts_with($nimUpper, 'ZM') || str_starts_with($nimUpper, 'ZT')) {
            return true;
        }

        $text = '';
        if ($facultyId) {
            $faculty = Faculty::find($facultyId);
            if ($faculty) {
                if (in_array(strtoupper($faculty->code), ['ZM', 'ZT'], true)) {
                    return true;
                }
                $text .= ' ' . $faculty->name;
            }
        }

        if ($studyProgramId) {
            $prodi = StudyProgram::find($studyProgramId);
            if ($prodi) {
                $text .= ' ' . $prodi->name;
            }
        }

        $lower = mb_strtolower(trim($text), 'UTF-8');

        return str_contains($lower, 'psdku')
            || str_contains($lower, 'morowali')
            || str_contains($lower, 'tojo una');
    }

    /**
     * Cek apakah kegiatan merupakan PKKMB (di mana PSDKU wajib online).
     */
    public function isPkkmbActivity(?Activity $activity): bool
    {
        if (! $activity) {
            return true;
        }

        return $activity->isPkkmb();
    }

    /**
     * Tentukan kode lokasi/gugus utama:
     * - PSDKU Morowali / Tojo Una-Una pada PKKMB -> G11 (Online)
     * - Akhiran 0 -> GU (Gedung / Gugus Utama)
     * - Akhiran 1 -> G1 (Gugus 1) ... dst sampai 9 -> G9
     */
    public function targetLocationCodeForNim(
        string $nim,
        ?int $facultyId = null,
        ?int $studyProgramId = null,
        ?Activity $activity = null
    ): string {
        if ($this->isPkkmbActivity($activity) && $this->isPsdku($nim, $facultyId, $studyProgramId)) {
            return 'G11';
        }

        $digits = preg_replace('/\D/', '', trim($nim));
        if ($digits === '' || $digits === null) {
            return 'GU';
        }

        $lastDigit = substr($digits, -1);

        return $lastDigit === '0' ? 'GU' : 'G' . $lastDigit;
    }

    /**
     * Cari ruangan tersedia berdasarkan digit terakhir NIM (atau G11 Online untuk PSDKU saat PKKMB)
     * dan kuota admin. Jika seluruh ruangan di gugus tujuan penuh, otomatis dialihkan (overflow)
     * ke ruangan lain yang belum penuh (khusus PSDKU tetap memprioritaskan ruangan online).
     */
    public function assignRoomForNim(
        string $nim,
        ?int $activityId = null,
        ?int $excludeStudentId = null,
        ?int $facultyId = null,
        ?int $studyProgramId = null
    ): ?Room {
        $activity = $activityId ? Activity::find($activityId) : Activity::active()->latest('id')->first();
        $isPsdkuOnline = $this->isPkkmbActivity($activity) && $this->isPsdku($nim, $facultyId, $studyProgramId);
        $targetCode = $this->targetLocationCodeForNim($nim, $facultyId, $studyProgramId, $activity);

        $rooms = Room::with('location')
            ->withCount([
                'students' => fn ($q) => $excludeStudentId
                    ? $q->where('id', '!=', $excludeStudentId)
                    : $q,
            ])
            ->when($activity?->id, function ($q) use ($activity) {
                $q->where(function ($sub) use ($activity) {
                    $sub->where('activity_id', $activity->id)->orWhereNull('activity_id');
                });
            })
            ->orderBy('code')
            ->get();

        if ($rooms->isEmpty()) {
            $rooms = Room::with('location')
                ->withCount([
                    'students' => fn ($q) => $excludeStudentId
                        ? $q->where('id', '!=', $excludeStudentId)
                        : $q,
                ])
                ->orderBy('code')
                ->get();
        }

        if ($rooms->isEmpty()) {
            return null;
        }

        $hasSpace = fn (Room $room): bool => $room->capacity === null || $room->students_count < $room->capacity;

        // Prioritas 1: ruangan di gugus tujuan (G11 untuk PSDKU saat PKKMB, atau GU/G1..G9 sesuai akhir NIM)
        $targetRooms = $rooms
            ->filter(fn (Room $room) => strtoupper((string) $room->location?->code) === $targetCode && $hasSpace($room))
            ->sortBy([
                ['students_count', 'asc'],
                ['code', 'asc'],
            ]);

        if ($targetRooms->isNotEmpty()) {
            return $targetRooms->first();
        }

        // Prioritas 2 (Overflow): khusus PSDKU wajib cari ruangan ONLINE lain terlebih dahulu
        if ($isPsdkuOnline) {
            $onlineOverflow = $rooms
                ->filter(fn (Room $room) => $room->type === Room::MODE_ONLINE && $hasSpace($room))
                ->sortBy([
                    ['students_count', 'asc'],
                    ['code', 'asc'],
                ]);

            if ($onlineOverflow->isNotEmpty()) {
                return $onlineOverflow->first();
            }
        }

        // Prioritas 3 (Overflow umum): cari ruangan lain yang belum penuh
        $overflowRooms = $rooms
            ->filter($hasSpace)
            ->sortBy([
                ['students_count', 'asc'],
                ['code', 'asc'],
            ]);

        return $overflowRooms->first();
    }

    /**
     * Distribusikan ulang seluruh mahasiswa berdasarkan akhiran NIM (atau G11 Online untuk PSDKU saat PKKMB)
     * dan kuota ruangan admin.
     *
     * @return array{assigned: int, overflowed: int, unassigned: int}
     */
    public function redistributeAll(?Activity $activity = null): array
    {
        $activity = $activity ?? Activity::active()->latest('id')->first();
        $stats = [
            'assigned' => 0,
            'overflowed' => 0,
            'unassigned' => 0,
        ];

        DB::transaction(function () use ($activity, &$stats) {
            /** @var Collection<int, Room> $rooms */
            $rooms = Room::with('location')
                ->when($activity, function ($q) use ($activity) {
                    $q->where(function ($sub) use ($activity) {
                        $sub->where('activity_id', $activity->id)->orWhereNull('activity_id');
                    });
                })
                ->orderBy('code')
                ->get();

            if ($rooms->isEmpty()) {
                $rooms = Room::with('location')->orderBy('code')->get();
            }

            // Counter in-memory agar distribusi cepat & akurat untuk ribuan mahasiswa
            $counts = [];
            foreach ($rooms as $room) {
                $counts[$room->id] = 0;
            }

            $hasSpace = function (Room $room) use (&$counts): bool {
                return $room->capacity === null || $counts[$room->id] < $room->capacity;
            };

            $students = Student::with(['user', 'faculty', 'studyProgram'])->orderBy('nim')->get();

            foreach ($students as $student) {
                $isPsdkuOnline = $this->isPkkmbActivity($activity) && $student->isPsdkuStudent();
                $targetCode = $this->targetLocationCodeForNim(
                    $student->nim,
                    $student->faculty_id,
                    $student->study_program_id,
                    $activity
                );

                $preferred = $rooms
                    ->filter(fn (Room $r) => strtoupper((string) $r->location?->code) === $targetCode && $hasSpace($r))
                    ->sortBy(fn (Room $r) => sprintf('%010d-%s', $counts[$r->id], $r->code))
                    ->first();

                $chosen = $preferred;
                $isOverflow = false;

                if (! $chosen && $isPsdkuOnline) {
                    $chosen = $rooms
                        ->filter(fn (Room $r) => $r->type === Room::MODE_ONLINE && $hasSpace($r))
                        ->sortBy(fn (Room $r) => sprintf('%010d-%s', $counts[$r->id], $r->code))
                        ->first();
                    $isOverflow = $chosen !== null;
                }

                if (! $chosen) {
                    $chosen = $rooms
                        ->filter($hasSpace)
                        ->sortBy(fn (Room $r) => sprintf('%010d-%s', $counts[$r->id], $r->code))
                        ->first();
                    $isOverflow = $chosen !== null;
                }

                if (! $chosen) {
                    $stats['unassigned']++;
                    continue;
                }

                $counts[$chosen->id]++;
                $student->update(['room_id' => $chosen->id]);
                if ($student->user) {
                    $student->user->update(['room_id' => $chosen->id]);
                }

                $stats['assigned']++;
                if ($isOverflow) {
                    $stats['overflowed']++;
                }
            }
        });

        return $stats;
    }
}
