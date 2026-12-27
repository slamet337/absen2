<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Faculty;
use App\Models\Location;
use App\Models\MasterStudent;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\StudentDataMatcher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Faculties (UNTAD)
        $facultiesData = [
            'A'  => 'Fakultas Keguruan dan Ilmu Pendidikan',
            'B'  => 'Fakultas Ilmu Sosial dan Ilmu Politik',
            'C'  => 'Fakultas Ekonomi dan Bisnis',
            'D'  => 'Fakultas Hukum',
            'E'  => 'Fakultas Pertanian',
            'F'  => 'Fakultas Teknik',
            'G'  => 'Fakultas Matematika dan Ilmu Pengetahuan Alam',
            'L'  => 'Fakultas Kehutanan',
            'N'  => 'Fakultas Kedokteran',
            'O'  => 'Fakultas Peternakan dan Perikanan',
            'P'  => 'Fakultas Kesehatan Masyarakat',
            'ZM' => 'PSDKU Kabupaten Morowali',
            'ZT' => 'PSDKU Kabupaten Tojo Una-Una',
        ];

        $faculties = [];
        foreach ($facultiesData as $code => $name) {
            $faculties[$code] = Faculty::updateOrCreate(
                ['code' => $code],
                ['name' => $name]
            );
        }

        // 2. Seed Representative Study Programs
        $prodiData = [
            'A' => ['Pendidikan Bahasa dan Sastra Indonesia', 'Pendidikan Bahasa Inggris', 'Pendidikan Matematika'],
            'B' => ['Ilmu Administrasi Publik', 'Ilmu Komunikasi', 'Sosiologi'],
            'C' => ['Manajemen', 'Akuntansi', 'Ilmu Ekonomi dan Studi Pembangunan'],
            'D' => ['Ilmu Hukum'],
            'E' => ['Agroteknologi', 'Agribisnis'],
            'F' => ['Teknik Informatika', 'Teknik Sipil', 'Teknik Elektro', 'Sistem Informasi'],
            'G' => ['Matematika', 'Fisika', 'Kimia', 'Biologi', 'Farmasi'],
            'L' => ['Kehutanan'],
            'N' => ['Pendidikan Dokter'],
            'O' => ['Peternakan', 'Akuakultur'],
            'P' => ['Kesehatan Masyarakat', 'Gizi'],
        ];

        $prodiMap = [];
        foreach ($prodiData as $facCode => $programs) {
            foreach ($programs as $progName) {
                $prodiMap[$progName] = StudyProgram::updateOrCreate(
                    [
                        'faculty_id' => $faculties[$facCode]->id,
                        'name' => $progName,
                    ]
                );
            }
        }

        // 3. Seed Default Active Activity & 4 Default Attendance Sessions (max 4)
        $activity = Activity::updateOrCreate(
            ['slug' => 'pkkmb-2025'],
            [
                'name' => 'PKKMB 2025',
                'description' => 'Pengenalan Kehidupan Kampus bagi Mahasiswa Baru Universitas Tadulako.',
                'location' => 'Kampus Bumi Tadulako Tondo, Universitas Tadulako, Palu',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(7)->toDateString(),
                'max_sessions' => 4,
                'is_active' => true,
            ]
        );

        $defaultSessions = [
            1 => ['name' => 'Sesi 1 - Registrasi Pagi', 'start_time' => '07:00:00', 'end_time' => '10:00:00', 'is_open' => true],
            2 => ['name' => 'Sesi 2 - Materi Pagi',     'start_time' => '10:00:00', 'end_time' => '13:00:00', 'is_open' => true],
            3 => ['name' => 'Sesi 3 - Materi Siang',    'start_time' => '13:00:00', 'end_time' => '16:00:00', 'is_open' => true],
            4 => ['name' => 'Sesi 4 - Penutupan',       'start_time' => '16:00:00', 'end_time' => '23:59:00', 'is_open' => true],
        ];

        $seededSessions = [];
        foreach ($defaultSessions as $num => $sess) {
            $seededSessions[$num] = AttendanceSession::updateOrCreate(
                [
                    'activity_id' => $activity->id,
                    'session_number' => $num,
                ],
                [
                    'name' => $sess['name'],
                    'session_date' => now()->toDateString(),
                    'start_time' => $sess['start_time'],
                    'end_time' => $sess['end_time'],
                    'is_open' => $sess['is_open'],
                ]
            );
        }

        // 4. Seed Lokasi Kegiatan (Umum, Gugus 1 s/d Gugus 11) lengkap dengan titik peta UNTAD Palu
        $baseLat = -0.8364000;
        $baseLng = 119.8937000;
        $locations = [];
        $locations['Umum'] = Location::updateOrCreate(
            ['code' => 'GU'],
            [
                'activity_id' => $activity->id,
                'name' => 'Gedung Umum',
                'description' => 'Area Ruang Umum Universitas Tadulako',
                'latitude' => $baseLat,
                'longitude' => $baseLng,
                'radius_meters' => 250,
            ]
        );
        for ($g = 1; $g <= 11; $g++) {
            $locations["Gugus {$g}"] = Location::updateOrCreate(
                ['code' => "G{$g}"],
                [
                    'activity_id' => $activity->id,
                    'name' => "Gugus {$g}",
                    'description' => "Lokasi Kegiatan Gugus {$g} Universitas Tadulako",
                    'latitude' => round($baseLat + (($g % 4) * 0.00055), 7),
                    'longitude' => round($baseLng + (intdiv($g - 1, 4) * 0.00065), 7),
                    'radius_meters' => 200,
                ]
            );
        }

        // 5. Seed Rooms / Kelas (terhubung ke Lokasi Kegiatan masing-masing)
        $offlineCodes = ['GU1A', 'GU2A', 'GU3A', 'GU4A', 'GU1B', 'GU2B', 'GU3B', 'GU4B'];
        $rooms = [];

        foreach ($offlineCodes as $code) {
            $shiftGroup = str_ends_with($code, 'A') ? 'A' : (str_ends_with($code, 'B') ? 'B' : null);
            $rooms[$code] = Room::updateOrCreate(
                ['code' => $code],
                [
                    'activity_id' => $activity->id,
                    'location_id' => $locations['Umum']->id,
                    'name' => 'Ruang Umum ' . $code,
                    'gugus' => 'Gedung Umum',
                    'shift_group' => $shiftGroup,
                    'type' => 'offline',
                    'meeting_link' => null,
                    'schedule_date' => now()->toDateString(),
                    'attendance_start_time' => '07:00:00',
                    'attendance_end_time' => '23:59:00',
                ]
            );
        }

        $gugusLinks = [
            1  => 'https://siakad.untad.ac.id/',
            2  => 'https://pmb.untad.ac.id/',
            3  => 'https://wisuda.untad.ac.id/',
            4  => 'https://untad.ac.id/',
            5  => 'https://untad.ac.id/',
            6  => 'https://untad.ac.id/',
            7  => 'https://untad.ac.id/',
            8  => 'https://untad.ac.id/',
            9  => 'https://untad.ac.id/',
            10 => 'https://untad.ac.id/',
            11 => 'https://untad.ac.id/',
        ];

        for ($g = 1; $g <= 10; $g++) {
            foreach (['Z1A', 'Z1B', 'Z2A', 'Z2B'] as $suffix) {
                $code = "G{$g}{$suffix}";
                $shiftGroup = str_ends_with($code, 'A') ? 'A' : 'B';
                $rooms[$code] = Room::updateOrCreate(
                    ['code' => $code],
                    [
                        'activity_id' => $activity->id,
                        'location_id' => $locations["Gugus {$g}"]->id,
                        'name' => "Gugus {$g} - Zoom {$suffix}",
                        'gugus' => "Gugus {$g}",
                        'shift_group' => $shiftGroup,
                        'type' => 'online',
                        'meeting_link' => $gugusLinks[$g],
                        'schedule_date' => now()->toDateString(),
                        'attendance_start_time' => '07:00:00',
                        'attendance_end_time' => '23:59:00',
                    ]
                );
            }
        }

        foreach (['G11Z1', 'G11Z2'] as $code) {
            $rooms[$code] = Room::updateOrCreate(
                ['code' => $code],
                [
                    'activity_id' => $activity->id,
                    'location_id' => $locations['Gugus 11']->id,
                    'name' => 'Gugus 11 - ' . $code,
                    'gugus' => 'Gugus 11',
                    'type' => 'online',
                    'meeting_link' => $gugusLinks[11],
                    'schedule_date' => now()->toDateString(),
                    'attendance_start_time' => '07:00:00',
                    'attendance_end_time' => '23:59:00',
                ]
            );
        }

        // 5. Seed Admin & Petugas Accounts
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Kemahasiswaan',
                'email' => 'admin@untad.ac.id',
                'password' => Hash::make('admin123'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'room_id' => null,
            ]
        );

        User::updateOrCreate(
            ['username' => 'petugas'],
            [
                'name' => 'Petugas Gugus 1',
                'email' => 'petugas1@untad.ac.id',
                'password' => Hash::make('petugas123'),
                'role' => User::ROLE_PETUGAS,
                'is_active' => true,
                'room_id' => $rooms['G1Z1A']->id,
            ]
        );

        User::updateOrCreate(
            ['username' => 'memed'],
            [
                'name' => 'Petugas Gugus 10',
                'email' => 'memed@untad.ac.id',
                'password' => Hash::make('memed123'),
                'role' => User::ROLE_PETUGAS,
                'is_active' => true,
                'room_id' => $rooms['G10Z1B']->id,
            ]
        );

        // 6. Seed Master Students (Data Resmi untuk Data Matching NIM + Nama + No. HP)
        $matcher = app(StudentDataMatcher::class);

        $masterOnlyStudents = [
            [
                'nim' => 'F5512510002',
                'name' => 'BUDI SANTOSO',
                'faculty' => 'F',
                'prodi' => 'Teknik Informatika',
                'phone' => '081234567890',
                'room' => 'G2Z1A',
            ],
            [
                'nim' => 'A1112510003',
                'name' => 'HUSNADIA ANGGREINY',
                'faculty' => 'A',
                'prodi' => 'Pendidikan Bahasa dan Sastra Indonesia',
                'phone' => '087715771773',
                'room' => 'G3Z1A',
            ],
        ];

        foreach ($masterOnlyStudents as $item) {
            MasterStudent::updateOrCreate(
                [
                    'activity_id' => $activity->id,
                    'nim' => $item['nim'],
                ],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'faculty_id' => $faculties[$item['faculty']]->id,
                    'study_program_id' => $prodiMap[$item['prodi']]->id,
                    'room_id' => $rooms[$item['room']]->id,
                    'scheduled_date' => now()->toDateString(),
                ]
            );
        }

        // 7. Seed Sample Students (sekaligus terdaftar di MasterStudent agar terverifikasi)
        $sampleStudents = [
            [
                'nim' => 'A1112510001',
                'name' => 'ALLEYSANDRA KIRSTIN ARTHA',
                'faculty' => 'A',
                'prodi' => 'Pendidikan Bahasa dan Sastra Indonesia',
                'phone' => '085399772473',
                'room' => 'G1Z1A',
                'attended' => true,
            ],
            [
                'nim' => 'A1112510002',
                'name' => 'FAJRIA',
                'faculty' => 'A',
                'prodi' => 'Pendidikan Bahasa dan Sastra Indonesia',
                'phone' => '081241995454',
                'room' => 'G1Z1A',
                'attended' => false,
            ],
            [
                'nim' => 'F5512510001',
                'name' => 'MOH. ANDRA MAULANA',
                'faculty' => 'F',
                'prodi' => 'Teknik Informatika',
                'phone' => '085194177202',
                'room' => 'G2Z1A',
                'attended' => true,
            ],
            [
                'nim' => 'C2012510001',
                'name' => 'NURUL ASRI WANI',
                'faculty' => 'C',
                'prodi' => 'Manajemen',
                'phone' => '082298870515',
                'room' => 'G3Z1A',
                'attended' => false,
            ],
            [
                'nim' => 'P1012510001',
                'name' => 'HUSNUN NAFISAH',
                'faculty' => 'P',
                'prodi' => 'Kesehatan Masyarakat',
                'phone' => '085341915331',
                'room' => 'G10Z1B',
                'attended' => false,
            ],
        ];

        foreach ($sampleStudents as $item) {
            MasterStudent::updateOrCreate(
                [
                    'activity_id' => $activity->id,
                    'nim' => $item['nim'],
                ],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'faculty_id' => $faculties[$item['faculty']]->id,
                    'study_program_id' => $prodiMap[$item['prodi']]->id,
                    'room_id' => $rooms[$item['room']]->id,
                    'scheduled_date' => now()->toDateString(),
                ]
            );

            $user = User::updateOrCreate(
                ['username' => $item['nim']],
                [
                    'name' => $item['name'],
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_MAHASISWA,
                    'is_active' => true,
                    'room_id' => $rooms[$item['room']]->id,
                ]
            );

            $student = Student::updateOrCreate(
                ['nim' => $item['nim']],
                [
                    'user_id' => $user->id,
                    'name' => $item['name'],
                    'faculty_id' => $faculties[$item['faculty']]->id,
                    'study_program_id' => $prodiMap[$item['prodi']]->id,
                    'room_id' => $rooms[$item['room']]->id,
                    'phone' => $item['phone'],
                    'scheduled_date' => now()->toDateString(),
                ]
            );

            $matcher->verifyAndSyncStudent($student);

            if ($item['attended']) {
                Attendance::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'activity_id' => $activity->id,
                        'attendance_date' => now()->toDateString(),
                        'session_number' => 1,
                    ],
                    [
                        'room_id' => $student->room_id,
                        'location_id' => $student->room?->location_id,
                        'attendance_session_id' => $seededSessions[1]->id,
                        'status' => Attendance::STATUS_HADIR,
                        'registered_at' => now(),
                        'recorded_by' => $admin->id,
                        'notes' => 'Registrasi awal (seeded)',
                    ]
                );
            }
        }
    }
}
