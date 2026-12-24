<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Faculty;
use App\Models\MasterStudent;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ImportLegacySqlCommand extends Command
{
    protected $signature = 'app:import-legacy-sql {--limit=0 : Batasi jumlah mahasiswa yang diimpor (0 = semua)}';

    protected $description = 'Impor data mahasiswa dari file legacy database/legacy/absensi.sql ke skema database Laravel 12 yang baru.';

    public function handle(): int
    {
        $sqlPath = database_path('legacy/absensi.sql');
        if (! file_exists($sqlPath)) {
            $this->error("File tidak ditemukan: {$sqlPath}");

            return self::FAILURE;
        }

        $this->info('Membaca data mahasiswa dari database/legacy/absensi.sql...');
        $content = file_get_contents($sqlPath);

        preg_match_all(
            "/\('([^']+)',\s*'([^']*)',\s*'((?:\\\\'|''|[^'])*)',\s*'((?:\\\\'|''|[^'])*)',\s*'([^']*)',\s*'([^']*)',\s*(\d+),\s*'([^']*)',\s*'([^']*)',\s*'([^']*)',\s*(NULL|'[^']*'),\s*'([^']*)',\s*'([^']*)',\s*'([^']*)',\s*'([^']*)'\)/",
            $content,
            $matches,
            PREG_SET_ORDER
        );

        if (empty($matches)) {
            $this->warn('Tidak ada baris data mahasiswa yang cocok di file SQL.');

            return self::FAILURE;
        }

        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $matches = array_slice($matches, 0, $limit);
        }

        $activity = Activity::active()->first() ?? Activity::first();
        $faculties = Faculty::pluck('id', 'code')->toArray();
        $rooms = Room::pluck('id', 'code')->toArray();
        $prodis = [];
        foreach (StudyProgram::all() as $sp) {
            $prodis[$sp->faculty_id . '|' . $sp->name] = $sp->id;
        }

        $bar = $this->output->createProgressBar(count($matches));
        $bar->start();

        $imported = 0;
        DB::transaction(function () use ($matches, $activity, &$faculties, &$rooms, &$prodis, &$imported, $bar) {
            foreach ($matches as $row) {
                $nim = trim($row[1]);
                $rawPassword = $row[2];
                $name = str_replace(["\\'", "''"], "'", trim($row[3]));
                $prodiName = str_replace(["\\'", "''"], "'", trim($row[4]));
                $facCode = trim($row[5]);
                $phone = trim($row[6]);
                $roomCode = trim($row[8]);
                $tgl = trim($row[10]);
                $status = trim($row[11], "'");
                $filePdf = trim($row[15]);

                if ($nim === '') {
                    $bar->advance();
                    continue;
                }

                if ($facCode !== '' && ! isset($faculties[$facCode])) {
                    $fac = Faculty::create(['code' => $facCode, 'name' => 'Fakultas ' . $facCode]);
                    $faculties[$facCode] = $fac->id;
                }
                $facultyId = $faculties[$facCode] ?? null;

                $prodiId = null;
                if ($facultyId && $prodiName !== '') {
                    $key = $facultyId . '|' . $prodiName;
                    if (! isset($prodis[$key])) {
                        $sp = StudyProgram::firstOrCreate([
                            'faculty_id' => $facultyId,
                            'name' => $prodiName,
                        ]);
                        $prodis[$key] = $sp->id;
                    }
                    $prodiId = $prodis[$key];
                }

                $roomId = null;
                if ($roomCode !== '') {
                    if (! isset($rooms[$roomCode])) {
                        $r = Room::create([
                            'activity_id' => $activity?->id,
                            'code' => $roomCode,
                            'name' => 'Ruangan ' . $roomCode,
                            'gugus' => preg_match('/^G(\d+)/', $roomCode, $gm) ? 'Gugus ' . $gm[1] : 'Umum',
                            'type' => str_contains($roomCode, 'Z') ? 'online' : 'offline',
                        ]);
                        $rooms[$roomCode] = $r->id;
                    }
                    $roomId = $rooms[$roomCode];
                }

                // Preserve existing bcrypt hash if valid; otherwise hash last 4 phone digits or default
                $passwordHash = str_starts_with($rawPassword, '$2y$')
                    ? $rawPassword
                    : Hash::make(strlen(preg_replace('/\D/', '', $phone)) >= 4 ? substr(preg_replace('/\D/', '', $phone), -4) : $nim);

                $user = User::updateOrCreate(
                    ['username' => $nim],
                    [
                        'name' => $name ?: $nim,
                        'password' => $passwordHash,
                        'role' => User::ROLE_MAHASISWA,
                        'is_active' => true,
                        'room_id' => $roomId,
                    ]
                );

                // Keep raw bcrypt hash directly without double hashing
                if (str_starts_with($rawPassword, '$2y$')) {
                    DB::table('users')->where('id', $user->id)->update(['password' => $rawPassword]);
                }

                $scheduledDate = ($tgl !== '' && $tgl !== '0000-00-00') ? $tgl : null;

                MasterStudent::updateOrCreate(
                    ['nim' => $nim],
                    [
                        'name' => $name ?: $nim,
                        'phone' => $phone ?: null,
                        'faculty_id' => $facultyId,
                        'study_program_id' => $prodiId,
                        'room_id' => $roomId,
                        'scheduled_date' => $scheduledDate,
                    ]
                );

                $student = Student::updateOrCreate(
                    ['nim' => $nim],
                    [
                        'user_id' => $user->id,
                        'name' => $name ?: $nim,
                        'faculty_id' => $facultyId,
                        'study_program_id' => $prodiId,
                        'room_id' => $roomId,
                        'phone' => $phone ?: null,
                        'statement_pdf_path' => $filePdf !== '' ? 'uploads/pdf/' . $filePdf : null,
                        'scheduled_date' => $scheduledDate,
                        'is_verified' => true,
                        'verification_status' => Student::VERIFICATION_MATCHED,
                        'verification_notes' => 'Terverifikasi dari data master legacy.',
                        'verified_at' => now(),
                    ]
                );

                if ($status === '1' && $activity) {
                    Attendance::updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'activity_id' => $activity->id,
                            'attendance_date' => $scheduledDate ?? now()->toDateString(),
                        ],
                        [
                            'room_id' => $roomId,
                            'status' => Attendance::STATUS_HADIR,
                            'registered_at' => now(),
                        ]
                    );
                }

                $imported++;
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info("Selesai! {$imported} data mahasiswa berhasil diimpor ke database baru.");

        return self::SUCCESS;
    }
}
