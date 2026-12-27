<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\AttendanceRequest;
use App\Models\AttendanceSession;
use App\Models\Certificate;
use App\Models\Faculty;
use App\Models\Location;
use App\Models\MasterStudent;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbsensiApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_page_and_auth_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Kemahasiswaan Untad');
        $this->get('/login')->assertOk()->assertSee('Log In');
        $this->get('/signup')->assertOk()->assertSee('Daftar Peserta PKKMB');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_login_and_access_all_admin_pages(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('Rekap Ruangan');
        $this->get('/data-master')->assertOk()->assertSee('BUDI SANTOSO');
        $this->get('/mahasiswa')->assertOk()->assertSee('A1112510001');
        $this->get('/kegiatan')->assertOk()->assertSee('PKKMB 2025');
        $this->get('/lokasi')->assertOk()->assertSee('Gugus 1');
        $this->get('/ruangan')->assertOk()->assertSee('G1Z1A');
        $this->get('/management-user')->assertOk()->assertSee('petugas');
        $this->get('/registrasi')->assertOk();
        $this->get('/mahasiswa/teregistrasi')->assertOk();
    }

    public function test_student_signup_with_matching_master_data_can_print_idcard(): void
    {
        Storage::fake('public');

        // MasterStudent seeded: F5512510002 / BUDI SANTOSO / 081234567890 (G2Z1A)
        // Test case-insensitive name & +62 phone normalization!
        $this->post('/signup', [
            'nim' => 'f5512510002',
            'name' => '  budi   santoso ',
            'phone' => '+62 812-3456-7890',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $student = Student::where('nim', 'F5512510002')->first();
        $this->assertNotNull($student);
        $this->assertTrue($student->is_verified);
        $this->assertSame(Student::VERIFICATION_MATCHED, $student->verification_status);
        $this->assertSame('G2Z1A', $student->room?->code);

        $this->post('/login', [
            'username' => 'F5512510002',
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('Data Cocok');
        $this->get('/mahasiswa/profil')->assertOk()->assertSee('Data Cocok & Terverifikasi');

        // Blocked from admin routes
        $this->get('/management-user')->assertRedirect('/blocked');

        // Upload PDF
        $pdf = UploadedFile::fake()->create('surat_pernyataan.pdf', 100, 'application/pdf');
        $this->post('/mahasiswa/upload-berkas', [
            'file_pdf' => $pdf,
        ])->assertRedirect('/mahasiswa/profil');

        $student->refresh();
        $this->assertNotNull($student->statement_pdf_path);
        Storage::disk('public')->assertExists($student->statement_pdf_path);

        // View own ID Card with SVG QR code
        $this->get('/mahasiswa/idcard/F5512510002')
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64,')
            ->assertSee('F5512510002');

        // Cannot view another student's ID card
        $this->get('/mahasiswa/idcard/A1112510001')->assertRedirect('/blocked');
    }

    public function test_student_with_mismatched_data_cannot_get_idcard_until_fixed(): void
    {
        // MasterStudent seeded: A1112510003 / HUSNADIA ANGGREINY / 087715771773
        // Daftar dengan Nama & No HP salah!
        $this->post('/signup', [
            'nim' => 'A1112510003',
            'name' => 'HUSNADIA SALAH KETIK',
            'phone' => '089999999999',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $student = Student::where('nim', 'A1112510003')->first();
        $this->assertFalse($student->is_verified);
        $this->assertSame(Student::VERIFICATION_MISMATCH, $student->verification_status);

        $this->post('/login', [
            'username' => 'A1112510003',
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');

        // Akses langsung URL ID Card WAJIB ditolak & redirect ke profil!
        $this->get('/mahasiswa/idcard/A1112510003')
            ->assertRedirect('/mahasiswa/profil');

        // Mahasiswa perbaiki Nama & No HP agar cocok dengan data master
        $this->put('/mahasiswa/profil', [
            'name' => 'HUSNADIA ANGGREINY',
            'phone' => '087715771773',
        ])->assertRedirect('/mahasiswa/profil');

        $student->refresh();
        $this->assertTrue($student->is_verified);
        $this->assertSame(Student::VERIFICATION_MATCHED, $student->verification_status);

        // Sekarang ID Card terbuka!
        $this->get('/mahasiswa/idcard/A1112510003')
            ->assertOk()
            ->assertSee('HUSNADIA ANGGREINY')
            ->assertSee('data:image/svg+xml;base64,');
    }

    public function test_student_not_in_master_data_cannot_get_idcard_until_added_by_admin(): void
    {
        $this->post('/signup', [
            'nim' => 'Z9992599999',
            'name' => 'MAHASISWA BARU',
            'phone' => '081111222233',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $student = Student::where('nim', 'Z9992599999')->first();
        $this->assertFalse($student->is_verified);
        $this->assertSame(Student::VERIFICATION_NOT_FOUND, $student->verification_status);

        $this->actingAs($student->user)
            ->get('/mahasiswa/idcard/Z9992599999')
            ->assertRedirect('/mahasiswa/profil');

        // Admin menambahkan ke Data Master -> otomatis re-match!
        $admin = User::where('username', 'admin')->first();
        $activeActivityId = Activity::active()->latest('id')->value('id');
        $this->actingAs($admin)->post('/data-master', [
            'nim' => 'Z9992599999',
            'name' => 'MAHASISWA BARU',
            'phone' => '081111222233',
        ])->assertRedirect(route('master-students.index', ['activity_id' => $activeActivityId]));

        $student->refresh();
        $this->assertTrue($student->is_verified);

        $this->actingAs($student->user)
            ->get('/mahasiswa/idcard/Z9992599999')
            ->assertOk()
            ->assertSee('MAHASISWA BARU');
    }

    public function test_petugas_room_scoped_attendance_registration(): void
    {
        $petugas = User::where('username', 'petugas')->first(); // Assigned to G1Z1A

        $this->actingAs($petugas)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('G1Z1A');

        // Student A1112510002 is in G1Z1A and not yet registered
        $this->actingAs($petugas)
            ->post('/registrasi', ['nim' => 'A1112510002'])
            ->assertRedirect('/registrasi');

        $student = Student::where('nim', 'A1112510002')->first();
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'status' => Attendance::STATUS_HADIR,
        ]);

        // Duplicate registration on same day should not create second row
        $this->actingAs($petugas)
            ->post('/registrasi', ['nim' => 'A1112510002'])
            ->assertRedirect('/registrasi');

        $this->assertSame(1, Attendance::where('student_id', $student->id)->count());

        // Student F5512510001 is in G2Z1A (different room!) -> rejected for petugas G1Z1A
        $otherStudent = Student::where('nim', 'F5512510001')->first();
        Attendance::where('student_id', $otherStudent->id)->delete();

        $this->actingAs($petugas)
            ->post('/registrasi', ['nim' => 'F5512510001'])
            ->assertRedirect('/registrasi');

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $otherStudent->id,
        ]);

        // Admin BOLEH mengabsen mahasiswa di ruangan mana pun (termasuk G2Z1A)
        $admin = User::where('username', 'admin')->first();
        $this->actingAs($admin)
            ->post('/registrasi', ['nim' => 'F5512510001', 'session_number' => 1])
            ->assertRedirect('/registrasi');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $otherStudent->id,
            'session_number' => 1,
            'status' => Attendance::STATUS_HADIR,
        ]);
    }

    public function test_mahasiswa_cannot_self_register_attendance(): void
    {
        $student = Student::where('nim', 'A1112510002')->first();

        // Akses halaman registrasi oleh mahasiswa WAJIB diblokir
        $this->actingAs($student->user)
            ->get('/registrasi')
            ->assertRedirect('/blocked');

        // Kirim POST registrasi mandiri oleh mahasiswa WAJIB diblokir & tidak mencatat kehadiran
        $this->actingAs($student->user)
            ->post('/registrasi', [
                'nim' => $student->nim,
                'session_number' => 1,
            ])
            ->assertRedirect('/blocked');

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $student->id,
        ]);
    }

    public function test_admin_can_crud_activity_room_and_user(): void
    {
        $admin = User::where('username', 'admin')->first();

        // Create Activity
        $this->actingAs($admin)->post('/kegiatan', [
            'name' => 'PKKMB 2026',
            'description' => 'Kegiatan baru',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'max_sessions' => 4,
            'is_active' => 1,
        ])->assertRedirect('/kegiatan');

        $this->assertDatabaseHas('activities', ['name' => 'PKKMB 2026', 'is_active' => 1, 'max_sessions' => 4]);

        // Create Room
        $activity = Activity::where('name', 'PKKMB 2026')->first();
        $this->actingAs($admin)->post('/ruangan', [
            'activity_id' => $activity->id,
            'code' => 'G99Z1',
            'name' => 'Gugus 99',
            'gugus' => 'Gugus 99',
            'type' => 'online',
            'meeting_link' => 'https://zoom.us/j/123456',
            'schedule_date' => now()->toDateString(),
            'attendance_start_time' => '07:00',
            'attendance_end_time' => '17:00',
        ])->assertRedirect('/ruangan');

        $room = Room::where('code', 'G99Z1')->first();
        $this->assertNotNull($room);

        // Create Petugas User
        $this->actingAs($admin)->post('/management-user', [
            'name' => 'Petugas Baru',
            'username' => 'petugas99',
            'password' => 'rahasia123',
            'role' => 'petugas',
            'room_id' => $room->id,
        ])->assertRedirect('/management-user');

        $this->assertDatabaseHas('users', [
            'username' => 'petugas99',
            'role' => 'petugas',
            'room_id' => $room->id,
        ]);
    }

    public function test_dynamic_attendance_sessions_capped_at_4_and_multi_session_checkin(): void
    {
        $admin = User::where('username', 'admin')->first();
        $petugas = User::where('username', 'petugas')->first(); // Room G1Z1A

        // Tidak boleh membuat kegiatan dengan lebih dari 4 sesi
        $this->actingAs($admin)->post('/kegiatan', [
            'name' => 'Kegiatan Invalid',
            'max_sessions' => 5,
        ])->assertSessionHasErrors('max_sessions');

        // Kegiatan aktif seeded punya 4 sesi (Sesi 1..4)
        $this->actingAs($admin)->get('/sesi-absen')->assertOk()->assertSee('Sesi 1');

        // Mahasiswa A1112510002 (G1Z1A) bisa absen Sesi 1, 2, 3, 4 di hari yang sama
        $student = Student::where('nim', 'A1112510002')->first();
        for ($s = 1; $s <= 4; $s++) {
            $this->actingAs($petugas)
                ->post('/registrasi', ['nim' => 'A1112510002', 'session_number' => $s])
                ->assertRedirect('/registrasi');
        }
        $this->assertSame(4, Attendance::where('student_id', $student->id)->count());

        // Sesi ke-5 harus ditolak
        $this->actingAs($petugas)
            ->post('/registrasi', ['nim' => 'A1112510002', 'session_number' => 5])
            ->assertRedirect('/registrasi');
        $this->assertSame(4, Attendance::where('student_id', $student->id)->count());

        // Tutup Sesi 2 lalu pastikan tidak bisa dipakai petugas untuk mahasiswa lain
        $session2 = AttendanceSession::where('session_number', 2)->first();
        $this->actingAs($admin)->patch("/sesi-absen/{$session2->id}/toggle")->assertRedirect();
        $this->assertFalse($session2->fresh()->is_open);

        $student1 = Student::where('nim', 'A1112510001')->first();
        $this->actingAs($petugas)
            ->post('/registrasi', ['nim' => 'A1112510001', 'session_number' => 2])
            ->assertRedirect('/registrasi');
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $student1->id,
            'session_number' => 2,
        ]);
    }

    public function test_student_attendance_requests_max_4_and_approval_creates_attendance(): void
    {
        Storage::fake('public');

        $student = Student::where('nim', 'A1112510002')->first(); // Room G1Z1A
        $petugasG1 = User::where('username', 'petugas')->first(); // Room G1Z1A
        $petugasG10 = User::where('username', 'memed')->first(); // Room G10Z1B

        $this->actingAs($student->user)->get('/request-absen')->assertOk()->assertSee('0 / 4');

        // Ajukan 4 request (Sesi 1..4) -> semuanya berhasil
        $types = ['susulan', 'izin', 'sakit', 'susulan'];
        for ($s = 1; $s <= 4; $s++) {
            $this->actingAs($student->user)->post('/request-absen', [
                'request_date' => now()->addDay()->toDateString(),
                'session_number' => $s,
                'type' => $types[$s - 1],
                'reason' => "Pengajuan absen untuk sesi {$s}",
                'attachment' => $s === 3 ? UploadedFile::fake()->create('surat_sakit.pdf', 50, 'application/pdf') : null,
            ])->assertRedirect('/request-absen');
        }

        $this->assertSame(4, AttendanceRequest::where('student_id', $student->id)->count());

        // Request ke-5 wajib ditolak (batas max 4)
        $this->actingAs($student->user)->post('/request-absen', [
            'request_date' => now()->addDays(2)->toDateString(),
            'session_number' => 1,
            'type' => 'izin',
            'reason' => 'Request ke lima harus ditolak',
        ])->assertRedirect('/request-absen');

        $this->assertSame(4, AttendanceRequest::where('student_id', $student->id)->count());

        // Petugas ruangan lain (G10Z1B) tidak boleh approve request mahasiswa G1Z1A
        $reqIzin = AttendanceRequest::where('student_id', $student->id)->where('session_number', 2)->first();
        $this->actingAs($petugasG10)->post("/request-absen/{$reqIzin->id}/approve")->assertRedirect('/blocked');

        // Petugas G1Z1A approve request izin -> otomatis tercatat di tabel attendances dengan status 'izin'
        $this->actingAs($petugasG1)->post("/request-absen/{$reqIzin->id}/approve")->assertRedirect('/request-absen');
        $this->assertSame(AttendanceRequest::STATUS_APPROVED, $reqIzin->fresh()->status);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'session_number' => 2,
            'status' => Attendance::STATUS_IZIN,
        ]);

        // Petugas G1Z1A reject request sesi 4 -> status rejected & tidak membuat attendance
        $req4 = AttendanceRequest::where('student_id', $student->id)->where('session_number', 4)->first();
        $this->actingAs($petugasG1)->post("/request-absen/{$req4->id}/reject")->assertRedirect('/request-absen');
        $this->assertSame(AttendanceRequest::STATUS_REJECTED, $req4->fresh()->status);
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $student->id,
            'session_number' => 4,
        ]);
    }

    public function test_certificate_only_issued_for_complete_hadir_attendance_and_verifiable(): void
    {
        $activity = Activity::active()->first();
        $student = Student::where('nim', 'A1112510002')->first(); // Room G1Z1A, 0 sessions initially
        $otherStudent = Student::where('nim', 'A1112510001')->first();
        $petugas = User::where('username', 'petugas')->first();

        // Belum hadir lengkap -> halaman sertifikat menampilkan Belum Lengkap & cetak diblokir
        $this->actingAs($student->user)
            ->get('/sertifikat')
            ->assertOk()
            ->assertSee('Belum Lengkap');

        $this->actingAs($student->user)
            ->get("/sertifikat/cetak/{$activity->id}/{$student->nim}")
            ->assertRedirect('/sertifikat');

        $this->assertDatabaseMissing('certificates', [
            'student_id' => $student->id,
            'activity_id' => $activity->id,
        ]);

        // Hadir 3 sesi + 1 sesi status 'izin' -> tetap belum lengkap (wajib 'hadir' lengkap)
        for ($s = 1; $s <= 3; $s++) {
            $this->actingAs($petugas)
                ->post('/registrasi', ['nim' => $student->nim, 'session_number' => $s])
                ->assertRedirect('/registrasi');
        }
        Attendance::create([
            'student_id' => $student->id,
            'activity_id' => $activity->id,
            'room_id' => $student->room_id,
            'session_number' => 4,
            'attendance_date' => today(),
            'status' => Attendance::STATUS_IZIN,
            'registered_at' => now(),
            'recorded_by' => $petugas->id,
        ]);

        $this->actingAs($student->user)
            ->get("/sertifikat/cetak/{$activity->id}/{$student->nim}")
            ->assertRedirect('/sertifikat');

        // Ubah sesi 4 menjadi 'hadir' -> sekarang 4/4 hadir lengkap -> berhak cetak sertifikat!
        Attendance::where('student_id', $student->id)
            ->where('session_number', 4)
            ->update(['status' => Attendance::STATUS_HADIR]);

        $this->actingAs($student->user)
            ->get('/sertifikat')
            ->assertOk()
            ->assertSee('Hadir Lengkap');

        $this->actingAs($student->user)
            ->get("/sertifikat/cetak/{$activity->id}/{$student->nim}")
            ->assertOk()
            ->assertSee('SERTIFIKAT')
            ->assertSee(strtoupper($student->name))
            ->assertSee('data:image/svg+xml;base64,');

        $certificate = Certificate::where('student_id', $student->id)
            ->where('activity_id', $activity->id)
            ->first();
        $this->assertNotNull($certificate);

        // Mahasiswa lain tidak boleh mengakses sertifikat milik mahasiswa ini
        $this->actingAs($otherStudent->user)
            ->get("/sertifikat/cetak/{$activity->id}/{$student->nim}")
            ->assertRedirect('/blocked');

        // Verifikasi QR publik: valid & invalid token
        $this->get("/sertifikat/verifikasi/{$certificate->verification_token}")
            ->assertOk()
            ->assertSee('SERTIFIKAT VALID')
            ->assertSee($certificate->certificate_number);

        $this->get('/sertifikat/verifikasi/token-tidak-valid')
            ->assertOk()
            ->assertSee('SERTIFIKAT TIDAK DITEMUKAN');
    }

    public function test_admin_can_manage_locations_and_link_to_rooms_and_attendance(): void
    {
        $admin = User::where('username', 'admin')->first();
        $activity = Activity::active()->first();

        // Seeded locations Gugus 1..11 exist
        $this->assertDatabaseHas('locations', ['code' => 'G1', 'name' => 'Gugus 1']);
        $this->assertDatabaseHas('locations', ['code' => 'G2', 'name' => 'Gugus 2']);

        // Create new Location (e.g. Gugus 12)
        $this->actingAs($admin)->post('/lokasi', [
            'activity_id' => $activity->id,
            'code' => 'g12',
            'name' => 'Gugus 12',
            'description' => 'Gedung Auditorium Utama',
        ])->assertRedirect('/lokasi');

        $location = Location::where('code', 'G12')->first();
        $this->assertNotNull($location);
        $this->assertSame('Gugus 12', $location->name);

        // Link new Room to Gugus 12
        $this->actingAs($admin)->post('/ruangan', [
            'activity_id' => $activity->id,
            'location_id' => $location->id,
            'code' => 'G12Z1A',
            'name' => 'Gugus 12 - Zoom 1A',
            'type' => 'online',
            'schedule_date' => now()->toDateString(),
        ])->assertRedirect('/ruangan');

        $room = Room::where('code', 'G12Z1A')->first();
        $this->assertSame($location->id, $room->location_id);
        $this->assertSame('Gugus 12', $room->gugus);

        // Attendance recorded for student in Gugus 1 stores location_id of Gugus 1
        $student = Student::where('nim', 'A1112510002')->first(); // Room G1Z1A -> Gugus 1
        $gugus1 = Location::where('code', 'G1')->first();

        $this->actingAs($admin)
            ->post('/registrasi', ['nim' => $student->nim, 'session_number' => 1])
            ->assertRedirect('/registrasi');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'location_id' => $gugus1->id,
            'session_number' => 1,
        ]);
    }

    public function test_map_gps_capture_and_geofencing_radius_validation(): void
    {
        $petugas = User::where('username', 'petugas')->first(); // Room G1Z1A -> Gugus 1
        $student = Student::where('nim', 'A1112510002')->first(); // Room G1Z1A -> Gugus 1
        $gugus1 = Location::where('code', 'G1')->first();

        $this->assertTrue($gugus1->hasCoordinates());

        // 1. Koordinat jauh di luar radius (~5 km dari Gugus 1) -> ditolak untuk Petugas!
        $this->actingAs($petugas)
            ->post('/registrasi', [
                'nim' => $student->nim,
                'session_number' => 1,
                'latitude' => $gugus1->latitude + 0.05,
                'longitude' => $gugus1->longitude + 0.05,
            ])
            ->assertRedirect('/registrasi');

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $student->id,
            'session_number' => 1,
        ]);

        // 2. Koordinat di dalam radius (~15 meter dari Gugus 1) -> berhasil & koordinat tersimpan!
        $nearLat = round($gugus1->latitude + 0.0001, 7);
        $nearLng = round($gugus1->longitude + 0.0001, 7);

        $this->actingAs($petugas)
            ->post('/registrasi', [
                'nim' => $student->nim,
                'session_number' => 1,
                'latitude' => $nearLat,
                'longitude' => $nearLng,
            ])
            ->assertRedirect('/registrasi');

        $attendance = Attendance::where('student_id', $student->id)->where('session_number', 1)->first();
        $this->assertNotNull($attendance);
        $this->assertNotNull($attendance->latitude);
        $this->assertNotNull($attendance->longitude);
        $this->assertLessThanOrEqual($gugus1->radius_meters, $attendance->distance_meters);
    }

    public function test_shift_group_a_and_b_rotation_day_1_and_day_2(): void
    {
        $activity = Activity::active()->first();
        $day1 = $activity->start_date->copy()->startOfDay();
        $day2 = $day1->copy()->addDay();

        $roomA = Room::where('code', 'G1Z1A')->first();
        $roomB = Room::where('code', 'G1Z1B')->first();

        $this->assertSame('A', $roomA->resolvedShiftGroup());
        $this->assertSame('B', $roomB->resolvedShiftGroup());

        // Hari ke-1: A = OFFLINE, B = ONLINE
        $this->assertSame(Room::MODE_OFFLINE, $roomA->modeForDate($day1, $activity));
        $this->assertSame(Room::MODE_ONLINE, $roomB->modeForDate($day1, $activity));

        // Hari ke-2: A = ONLINE, B = OFFLINE
        $this->assertSame(Room::MODE_ONLINE, $roomA->modeForDate($day2, $activity));
        $this->assertSame(Room::MODE_OFFLINE, $roomB->modeForDate($day2, $activity));

        // Pastikan jadwal rotasi terlihat di dashboard mahasiswa
        $studentA = Student::where('nim', 'A1112510002')->first(); // G1Z1A
        $this->actingAs($studentA->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Kode A')
            ->assertSee('OFFLINE')
            ->assertSee('ONLINE');
    }

    public function test_timed_qr_attendance_generated_by_panitia_and_scanned_by_student(): void
    {
        $petugas = User::where('username', 'petugas')->first(); // Room G1Z1A (Offline Day 1)
        $admin = User::where('username', 'admin')->first();
        $roomA = Room::where('code', 'G1Z1A')->first();
        $roomB = Room::where('code', 'G1Z1B')->first();
        $gugus1 = Location::where('code', 'G1')->first();

        $studentA = Student::where('nim', 'A1112510002')->first(); // G1Z1A
        $studentOtherRoom = Student::where('nim', 'F5512510001')->first(); // G2Z1A

        // 1. Petugas G1Z1A tidak boleh membuat QR untuk ruangan lain (G1Z1B)
        $this->actingAs($petugas)
            ->post('/qr-absen', [
                'room_id' => $roomB->id,
                'session_number' => 1,
                'duration_minutes' => 10,
            ])
            ->assertRedirect('/blocked');

        // 2. Petugas G1Z1A (Offline Day 1) membuat QR berwaktu 10 menit untuk Sesi 2 dengan GPS wajib
        $response = $this->actingAs($petugas)->post('/qr-absen', [
            'room_id' => $roomA->id,
            'session_number' => 2,
            'duration_minutes' => 10,
            'require_gps' => 1,
        ]);

        $qrToken = AttendanceQrToken::latest('id')->first();
        $this->assertNotNull($qrToken);
        $this->assertSame(Room::MODE_OFFLINE, $qrToken->mode);
        $this->assertSame(2, $qrToken->session_number);
        $this->assertTrue($qrToken->require_gps);
        $this->assertSame(10, $qrToken->duration_minutes);
        $response->assertRedirect(route('qr-absen.display', $qrToken));

        // Halaman display menampilkan QR SVG
        $this->actingAs($petugas)
            ->get(route('qr-absen.display', $qrToken))
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64,')
            ->assertSee('G1Z1A');

        // 3. Mahasiswa dari ruangan lain ditolak
        $this->actingAs($studentOtherRoom->user)
            ->post('/scan-absen', [
                'token' => $qrToken->token,
                'latitude' => $gugus1->latitude,
                'longitude' => $gugus1->longitude,
            ])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentOtherRoom->id,
            'session_number' => 2,
            'notes' => 'Scan QR Absen (OFFLINE) Sesi 2',
        ]);

        // 4. Mahasiswa G1Z1A tanpa GPS saat require_gps aktif -> ditolak
        $this->actingAs($studentA->user)
            ->post('/scan-absen', ['token' => $qrToken->token])
            ->assertRedirect(route('qr-absen.scan', ['token' => $qrToken->token]));

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentA->id,
            'session_number' => 2,
        ]);

        // 5. Mahasiswa G1Z1A dengan GPS di luar radius -> ditolak
        $this->actingAs($studentA->user)
            ->post('/scan-absen', [
                'token' => $qrToken->token,
                'latitude' => $gugus1->latitude + 0.05,
                'longitude' => $gugus1->longitude + 0.05,
            ])
            ->assertRedirect(route('qr-absen.scan', ['token' => $qrToken->token]));

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentA->id,
            'session_number' => 2,
        ]);

        // 6. Mahasiswa G1Z1A scan QR URL penuh dengan GPS valid di dalam radius -> BERHASIL!
        $this->actingAs($studentA->user)
            ->post('/scan-absen', [
                'token' => route('qr-absen.scan', ['token' => $qrToken->token]),
                'latitude' => $gugus1->latitude,
                'longitude' => $gugus1->longitude,
            ])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $studentA->id,
            'room_id' => $roomA->id,
            'session_number' => 2,
            'status' => Attendance::STATUS_HADIR,
        ]);

        // 7. Live JSON status menunjukkan peserta hadir (A1112510002 baru scan)
        $this->actingAs($petugas)
            ->getJson(route('qr-absen.status', $qrToken))
            ->assertOk()
            ->assertJson(['active' => true, 'scanned_count' => 1])
            ->assertJsonFragment(['nim' => 'A1112510002', 'distance' => 0]);

        // 8. QR kedaluwarsa -> ditolak
        $expiredQr = AttendanceQrToken::create([
            'activity_id' => $qrToken->activity_id,
            'room_id' => $roomA->id,
            'attendance_session_id' => $qrToken->attendance_session_id,
            'session_number' => 4,
            'mode' => Room::MODE_OFFLINE,
            'token' => 'expired-token-123456',
            'duration_minutes' => 5,
            'require_gps' => false,
            'expires_at' => now()->subMinute(),
            'created_by' => $petugas->id,
        ]);

        $this->actingAs($studentA->user)
            ->post('/scan-absen', ['token' => $expiredQr->token])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentA->id,
            'session_number' => 4,
        ]);

        // 9. Mode ONLINE (Kode B pada Hari ke-1): require_gps otomatis FALSE & bisa scan tanpa GPS!
        $this->actingAs($admin)->post('/qr-absen', [
            'room_id' => $roomB->id,
            'session_number' => 1,
            'duration_minutes' => 15,
            'require_gps' => 1, // Harus otomatis dimatikan oleh backend untuk mode ONLINE
        ]);

        $qrOnline = AttendanceQrToken::latest('id')->first();
        $this->assertSame(Room::MODE_ONLINE, $qrOnline->mode);
        $this->assertFalse($qrOnline->require_gps);

        // Pindahkan studentA sementara ke G1Z1B untuk uji scan online tanpa GPS
        $studentA->update(['room_id' => $roomB->id]);
        $studentA->user->update(['room_id' => $roomB->id]);

        // Gunakan sesi 3 pada roomB
        $this->actingAs($admin)->post('/qr-absen', [
            'room_id' => $roomB->id,
            'session_number' => 3,
            'duration_minutes' => 15,
        ]);
        $qrOnlineS3 = AttendanceQrToken::latest('id')->first();

        $this->actingAs($studentA->user)
            ->post('/scan-absen', ['token' => $qrOnlineS3->token]) // Tanpa GPS!
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $studentA->id,
            'room_id' => $roomB->id,
            'session_number' => 3,
            'status' => Attendance::STATUS_HADIR,
        ]);

        // 10. Revoke QR -> tidak bisa dipakai lagi
        $this->actingAs($admin)->patch(route('qr-absen.revoke', $qrOnline))->assertRedirect('/qr-absen');
        $this->assertTrue($qrOnline->fresh()->isRevoked());
    }

    public function test_auto_room_assignment_by_nim_suffix_and_capacity_overflow(): void
    {
        $admin = User::where('username', 'admin')->first();
        $activity = Activity::active()->first();

        // Set semua ruangan menjadi kuota 1 agar mudah menguji overflow
        Room::query()->update(['capacity' => 1]);

        $service = app(\App\Services\RoomAssignmentService::class);
        $this->assertSame('GU', $service->targetLocationCodeForNim('A1112510010'));
        $this->assertSame('G1', $service->targetLocationCodeForNim('F5512510001'));
        $this->assertSame('G2', $service->targetLocationCodeForNim('C2012510002'));

        // Kosongkan ruangan dulu lalu uji penempatan otomatis saat mahasiswa daftar
        Student::query()->update(['room_id' => null]);

        // 1. Akhiran 0 -> wajib masuk ke lokasi GU
        $roomZero = $service->assignRoomForNim('A1112510010', $activity->id);
        $this->assertSame('GU', $roomZero->location->code);

        // 2. Akhiran 1 -> wajib masuk ke lokasi G1
        $roomOne = $service->assignRoomForNim('A1112510011', $activity->id);
        $this->assertSame('G1', $roomOne->location->code);

        // 3. Penuhi SEMUA ruangan di Gugus 1 (G1) dengan kuota 1
        $g1Location = Location::where('code', 'G1')->first();
        $g1Rooms = Room::where('location_id', $g1Location->id)->get();
        foreach ($g1Rooms as $idx => $room) {
            $u = User::create([
                'name' => "Fill G1 {$idx}",
                'username' => "FILLG1{$idx}",
                'password' => bcrypt('secret123'),
                'role' => User::ROLE_MAHASISWA,
                'is_active' => true,
                'room_id' => $room->id,
            ]);
            Student::create([
                'user_id' => $u->id,
                'nim' => "FILLG1{$idx}1",
                'name' => "Fill G1 {$idx}",
                'room_id' => $room->id,
            ]);
        }

        // 4. Mahasiswa baru berakhiran 1 -> karena semua ruangan G1 sudah PENUH, otomatis overflow ke gugus lain!
        $overflowRoom = $service->assignRoomForNim('F5512510091', $activity->id);
        $this->assertNotNull($overflowRoom);
        $this->assertNotSame('G1', $overflowRoom->location->code);

        // 5. Signup lewat form (tanpa room_id di master) -> otomatis masuk ruangan tersedia & bukan G1
        $this->post('/signup', [
            'nim' => 'F5512510081',
            'name' => 'Test Overflow',
            'phone' => '081299998888',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $newStudent = Student::where('nim', 'F5512510081')->with('room.location')->first();
        $this->assertNotNull($newStudent->room_id);
        $this->assertNotSame('G1', $newStudent->room->location->code);

        // 6. Admin update kuota ruangan & jalankan redistribusi massal
        $this->actingAs($admin)->put(route('ruangan.update', $g1Rooms->first()), [
            'activity_id' => $activity->id,
            'location_id' => $g1Location->id,
            'code' => $g1Rooms->first()->code,
            'name' => $g1Rooms->first()->name,
            'shift_group' => 'A',
            'capacity' => 50,
            'type' => 'online',
        ])->assertRedirect('/ruangan');

        $this->assertSame(50, $g1Rooms->first()->fresh()->capacity);

        $this->actingAs($admin)
            ->post(route('ruangan.redistribute'))
            ->assertRedirect('/ruangan');

        $this->assertSame(0, Student::whereNull('room_id')->count());
    }

    public function test_admin_can_delete_all_master_data_and_reset_student_verification(): void
    {
        $admin = User::where('username', 'admin')->first();
        $student = Student::where('nim', 'A1112510001')->first();

        $this->assertGreaterThan(0, MasterStudent::count());
        $this->assertTrue($student->is_verified);

        // Mahasiswa biasa tidak boleh menghapus semua data master
        $this->actingAs($student->user)
            ->delete(route('master-students.destroy-all'))
            ->assertRedirect('/blocked');
        $this->assertGreaterThan(0, MasterStudent::count());

        // Halaman /data-master menampilkan tombol Hapus Keseluruhan dan tidak lagi menampilkan Export CSV
        $this->actingAs($admin)
            ->get(route('master-students.index'))
            ->assertOk()
            ->assertSee('Hapus Keseluruhan')
            ->assertSee('Import CSV / Excel')
            ->assertDontSee('Export CSV');

        // Admin menghapus seluruh data master -> tabel kosong & status verifikasi akun mahasiswa direset
        $this->actingAs($admin)
            ->delete(route('master-students.destroy-all'))
            ->assertRedirect('/data-master');

        $this->assertSame(0, MasterStudent::count());

        $student->refresh();
        $this->assertFalse($student->is_verified);
        $this->assertSame(Student::VERIFICATION_NOT_FOUND, $student->verification_status);
        $this->assertNull($student->verified_at);
    }

    public function test_admin_can_import_master_data_csv_and_auto_sync_student_room(): void
    {
        $admin = User::where('username', 'admin')->first();

        // Buat 1 akun mahasiswa yang belum ada di master_students (status not_found)
        $user = User::create([
            'name' => 'Siti Aisyah',
            'username' => 'F5512510099',
            'password' => bcrypt('secret123'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
        ]);
        $student = Student::create([
            'user_id' => $user->id,
            'nim' => 'F5512510099',
            'name' => 'Siti Aisyah',
            'phone' => '085212345678',
            'is_verified' => false,
            'verification_status' => Student::VERIFICATION_NOT_FOUND,
        ]);

        // Download template CSV
        $tpl = $this->actingAs($admin)->get(route('master-students.template'));
        $tpl->assertOk();
        $this->assertStringContainsString('nim,nama,no_hp', $tpl->streamedContent());

        // Mahasiswa biasa tidak boleh import
        $this->actingAs($user)
            ->post(route('master-students.import'))
            ->assertRedirect('/blocked');

        // Buat CSV dengan delimiter titik koma ';' (format default Excel Indonesia) + UTF-8 BOM
        $csvContent = "\xEF\xBB\xBF"
            . "NIM;Nama Resmi;Nomor HP Resmi;Fakultas;Program Studi;Ruangan;Tanggal Sesi\n"
            . "F5512510099;SITI AISYAH;0852-1234-5678;F;Teknik Informatika;G2Z1A;" . now()->toDateString() . "\n"
            . "G1012510005;AGUS SALIM;081345678901;G;Matematika;;" . now()->toDateString() . "\n"
            . ";;;;;;\n";

        $file = UploadedFile::fake()->createWithContent('master_untad.csv', $csvContent);

        $activeActivityId = Activity::active()->latest('id')->value('id');
        $this->actingAs($admin)
            ->post(route('master-students.import'), ['file' => $file])
            ->assertRedirect(route('master-students.index', ['activity_id' => $activeActivityId]));

        // Pastikan baris baru & baris existing masuk ke master_students
        $this->assertDatabaseHas('master_students', [
            'nim' => 'F5512510099',
            'name' => 'SITI AISYAH',
        ]);
        $this->assertDatabaseHas('master_students', [
            'nim' => 'G1012510005',
            'name' => 'AGUS SALIM',
        ]);

        // Akun mahasiswa F5512510099 langsung terverifikasi & ruangannya tersinkron ke G2Z1A!
        $student->refresh();
        $this->assertTrue($student->is_verified);
        $this->assertSame(Student::VERIFICATION_MATCHED, $student->verification_status);
        $this->assertSame('G2Z1A', $student->room?->code);
        $this->assertSame($student->room_id, $student->user->fresh()->room_id);
    }

    public function test_activity_optional_statement_pdf_setting_controls_student_profile(): void
    {
        $admin = User::where('username', 'admin')->first();
        $activity = Activity::active()->first();
        $student = Student::where('nim', 'A1112510002')->first(); // verified, no PDF uploaded

        // Default: wajib upload surat pernyataan (requires_statement_pdf = true)
        $this->assertTrue($activity->requires_statement_pdf);
        $this->actingAs($student->user)
            ->get('/mahasiswa/profil')
            ->assertOk()
            ->assertSee('Upload Surat Pernyataan')
            ->assertDontSee('Cetak ID Card');

        // Admin matikan kewajiban surat pernyataan pada kegiatan aktif
        $this->actingAs($admin)->put(route('kegiatan.update', $activity), [
            'name' => $activity->name,
            'description' => $activity->description,
            'location' => $activity->location,
            'start_date' => $activity->start_date?->format('Y-m-d'),
            'end_date' => $activity->end_date?->format('Y-m-d'),
            'max_sessions' => $activity->max_sessions,
            'is_active' => 1,
            // requires_statement_pdf tidak dikirim -> false
        ])->assertRedirect('/kegiatan');

        $this->assertFalse($activity->fresh()->requires_statement_pdf);

        // Sekarang halaman /data kegiatan menampilkan badge "Tidak Wajib"
        $this->actingAs($admin)
            ->get('/kegiatan')
            ->assertOk()
            ->assertSee('Tidak Wajib');

        // Profil mahasiswa langsung menampilkan tombol Cetak ID Card tanpa wajib upload PDF!
        $this->actingAs($student->user)
            ->get('/mahasiswa/profil')
            ->assertOk()
            ->assertSee('tidak mewajibkan')
            ->assertSee('Cetak ID Card')
            ->assertDontSee('name="file_pdf"', false);
    }

    public function test_scan_qr_and_dashboard_follow_active_activity_sessions_from_admin(): void
    {
        $admin = User::where('username', 'admin')->first();
        $student = Student::where('nim', 'A1112510002')->first();

        // Buat kegiatan baru aktif dengan hanya 2 sesi
        $this->actingAs($admin)->post('/kegiatan', [
            'name' => 'Workshop AI 2026',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'max_sessions' => 2,
            'is_active' => 1,
        ])->assertRedirect('/kegiatan');

        $workshop = Activity::where('name', 'Workshop AI 2026')->first();
        $this->assertSame(2, $workshop->sessions()->count());

        // Tutup Sesi 2 oleh Admin
        $sess2 = $workshop->sessions()->where('session_number', 2)->first();
        $this->actingAs($admin)->patch(route('sesi-absen.toggle', $sess2))->assertRedirect();

        // Di /scan-absen & /dashboard mahasiswa -> tampil Sesi 1 (Dibuka) & Sesi 2 (Ditutup), TIDAK ada Sesi 3/4!
        $this->actingAs($student->user)
            ->get('/scan-absen')
            ->assertOk()
            ->assertSee('Workshop AI 2026')
            ->assertSee('Sesi 1')
            ->assertSee('Sesi 2')
            ->assertSee('Sesi Dibuka')
            ->assertSee('Sesi Ditutup')
            ->assertDontSee('Sesi 3')
            ->assertDontSee('Sesi 4');

        $this->actingAs($student->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Workshop AI 2026')
            ->assertSee('Sesi 1')
            ->assertSee('Sesi 2')
            ->assertDontSee('Sesi 3');

        // Jika Admin menaikkan max_sessions menjadi 4 -> Sesi 3 & Sesi 4 otomatis dibuat dan tampil!
        $this->actingAs($admin)->put(route('kegiatan.update', $workshop), [
            'name' => $workshop->name,
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'max_sessions' => 4,
            'is_active' => 1,
        ])->assertRedirect('/kegiatan');

        $this->assertSame(4, $workshop->sessions()->count());

        $this->actingAs($student->user)
            ->get('/scan-absen')
            ->assertOk()
            ->assertSee('Sesi 3')
            ->assertSee('Sesi 4');

        // Kegiatan 1 hari (start_date == end_date) -> hanya tampil Hari ke-1 (tidak ada Hari ke-2)
        $this->actingAs($student->user)
            ->get('/scan-absen')
            ->assertOk()
            ->assertSee('Hari ke-1')
            ->assertDontSee('Hari ke-2');

        $this->actingAs($admin)
            ->get('/ruangan')
            ->assertOk();
    }

    public function test_psdku_morowali_and_tojo_una_una_are_online_only_for_pkkmb(): void
    {
        $activity = Activity::active()->first(); // PKKMB 2025
        $day1 = $activity->start_date->copy()->startOfDay();
        $day2 = $day1->copy()->addDay();

        $facMorowali = Faculty::where('code', 'ZM')->first();
        $facTouna = Faculty::where('code', 'ZT')->first();

        $prodiMorowali = StudyProgram::create([
            'faculty_id' => $facMorowali->id,
            'name' => 'Teknik Informatika PSDKU Morowali',
        ]);
        $prodiTouna = StudyProgram::create([
            'faculty_id' => $facTouna->id,
            'name' => 'Manajemen PSDKU Tojo Una-Una',
        ]);

        // 1. Signup mahasiswa PSDKU Morowali (akhiran NIM 1) -> WAJIB masuk G11 (Online), bukan G1!
        $this->post('/signup', [
            'nim' => 'F5512519001',
            'name' => 'Peserta Morowali',
            'faculty_id' => $facMorowali->id,
            'study_program_id' => $prodiMorowali->id,
            'phone' => '081234500001',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $morowali = Student::with(['room.location', 'faculty', 'studyProgram'])->where('nim', 'F5512519001')->first();
        $this->assertTrue($morowali->isPsdkuStudent());
        $this->assertTrue($morowali->isPsdkuOnlineOnly($activity));
        $this->assertSame('G11', $morowali->room->location->code);
        $this->assertSame(Room::MODE_ONLINE, $morowali->room->type);

        // 2. Signup mahasiswa PSDKU Tojo Una-Una (akhiran NIM 0) -> WAJIB masuk G11 (Online), bukan GU!
        $this->post('/signup', [
            'nim' => 'C2012519000',
            'name' => 'Peserta Tojo Una-Una',
            'faculty_id' => $facTouna->id,
            'study_program_id' => $prodiTouna->id,
            'phone' => '081234500002',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $touna = Student::with(['room.location', 'faculty', 'studyProgram'])->where('nim', 'C2012519000')->first();
        $this->assertTrue($touna->isPsdkuStudent());
        $this->assertTrue($touna->isPsdkuOnlineOnly($activity));
        $this->assertSame('G11', $touna->room->location->code);

        // 3. Bahkan jika secara manual diletakkan di ruangan Kode A (G1Z1A), mode tetap ONLINE di Hari 1 & Hari 2!
        $roomA = Room::where('code', 'G1Z1A')->first();
        $morowali->update(['room_id' => $roomA->id]);
        $morowali->refresh();

        $this->assertSame(Room::MODE_ONLINE, $roomA->modeForDate($day1, $activity, $morowali));
        $this->assertSame(Room::MODE_ONLINE, $roomA->modeForDate($day2, $activity, $morowali));

        $this->actingAs($morowali->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Khusus Online (PSDKU)')
            ->assertSee('ONLINE')
            ->assertDontSee('HARI INI: OFFLINE');

        $this->actingAs($morowali->user)
            ->get('/scan-absen')
            ->assertOk()
            ->assertSee('Khusus Online (PSDKU)')
            ->assertDontSee('OFFLINE');

        // 4. Scan QR tanpa GPS tetap diizinkan untuk PSDKU pada PKKMB meski QR bertanda require_gps = true
        MasterStudent::firstOrCreate(
            ['activity_id' => $activity->id, 'nim' => $morowali->nim],
            ['name' => $morowali->name, 'phone' => $morowali->phone, 'room_id' => $roomA->id]
        );
        $qrOffline = AttendanceQrToken::create([
            'activity_id' => $activity->id,
            'room_id' => $roomA->id,
            'session_number' => 1,
            'mode' => Room::MODE_OFFLINE,
            'token' => 'psdku-online-bypass-token',
            'duration_minutes' => 15,
            'require_gps' => true,
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($morowali->user)
            ->post('/scan-absen', ['token' => $qrOffline->token]) // Tanpa GPS
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $morowali->id,
            'room_id' => $roomA->id,
            'session_number' => 1,
            'status' => Attendance::STATUS_HADIR,
        ]);

        // 5. Pada kegiatan NON-PKKMB, aturan online-only PKKMB tidak berlaku
        $nonPkkmb = Activity::create([
            'name' => 'Seminar Nasional',
            'slug' => 'seminar-nasional',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'max_sessions' => 2,
            'is_active' => false,
        ]);
        $this->assertFalse($morowali->isPsdkuOnlineOnly($nonPkkmb));
    }

    public function test_pkkmb_shared_qr_sesi_1_online_only_timed_and_sesi_2_to_4_offline_plus_online(): void
    {
        $admin = User::where('username', 'admin')->first();
        $petugas = User::where('username', 'petugas')->first(); // G1Z1A (Offline Day 1)
        $activity = Activity::active()->first();
        $this->assertTrue($activity->isPkkmb());

        $roomA = Room::where('code', 'G1Z1A')->first(); // Kode A = OFFLINE Day 1
        $roomB = Room::where('code', 'G1Z1B')->first(); // Kode B = ONLINE Day 1
        $gugus1 = Location::where('code', 'G1')->first();

        $studentOffline = Student::where('nim', 'A1112510002')->first(); // G1Z1A (Offline)
        $onlineUser = User::create([
            'name' => 'Mahasiswa Online QR',
            'username' => 'F5512588888',
            'password' => bcrypt('secret123'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
            'room_id' => $roomB->id,
        ]);
        $studentOnline = Student::create([
            'user_id' => $onlineUser->id,
            'nim' => 'F5512588888',
            'name' => 'Mahasiswa Online QR',
            'room_id' => $roomB->id,
        ]);
        MasterStudent::create([
            'activity_id' => $activity->id,
            'nim' => 'F5512588888',
            'name' => 'Mahasiswa Online QR',
            'room_id' => $roomB->id,
        ]);

        $psdkuFaculty = Faculty::where('code', 'ZM')->first();
        $psdkuUser = User::create([
            'name' => 'Mahasiswa PSDKU QR',
            'username' => 'ZM101259999',
            'password' => bcrypt('secret123'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
            'room_id' => $roomA->id, // Sengaja di ruangan A untuk uji override online-only PSDKU
        ]);
        $studentPsdku = Student::create([
            'user_id' => $psdkuUser->id,
            'nim' => 'ZM101259999',
            'name' => 'Mahasiswa PSDKU QR',
            'faculty_id' => $psdkuFaculty->id,
            'room_id' => $roomA->id,
        ]);
        MasterStudent::create([
            'activity_id' => $activity->id,
            'nim' => 'ZM101259999',
            'name' => 'Mahasiswa PSDKU QR',
            'faculty_id' => $psdkuFaculty->id,
            'room_id' => $roomA->id,
        ]);

        // 1. Petugas ruangan OFFLINE ditolak membuat QR Sesi 1 PKKMB (wajib via /registrasi)
        $this->actingAs($petugas)
            ->post('/qr-absen', [
                'room_id' => $roomA->id,
                'session_number' => 1,
                'duration_minutes' => 10,
            ])
            ->assertRedirect(route('qr-absen.manage'));

        $this->assertDatabaseMissing('attendance_qr_tokens', [
            'room_id' => $roomA->id,
            'session_number' => 1,
        ]);

        // 2. Petugas tidak boleh membuat QR bersama (scope = 'all')
        $this->actingAs($petugas)
            ->post('/qr-absen', [
                'scope' => 'all',
                'session_number' => 1,
                'duration_minutes' => 10,
            ])
            ->assertRedirect('/blocked');

        // 3. Admin membuat QR bersama berwaktu (15 menit) untuk Sesi 1 PKKMB -> hanya ONLINE yang boleh scan
        $this->actingAs($admin)
            ->post('/qr-absen', [
                'scope' => 'all',
                'session_number' => 1,
                'duration_minutes' => 15,
                'require_gps' => 1, // Harus otomatis mati karena Sesi 1 bersama = ONLINE saja
            ])
            ->assertRedirect();

        $qrSesi1 = AttendanceQrToken::latest('id')->first();
        $this->assertTrue($qrSesi1->isGlobal());
        $this->assertNull($qrSesi1->room_id);
        $this->assertSame(Room::MODE_ONLINE, $qrSesi1->mode);
        $this->assertFalse($qrSesi1->require_gps);
        $this->assertSame(15, $qrSesi1->duration_minutes);

        // Petugas tidak boleh mengakses display / status / revoke QR bersama
        $this->actingAs($petugas)
            ->get(route('qr-absen.display', $qrSesi1))
            ->assertRedirect('/blocked');
        $this->actingAs($petugas)
            ->getJson(route('qr-absen.status', $qrSesi1))
            ->assertForbidden();

        // 3a. Mahasiswa OFFLINE ditolak pada preview maupun POST Sesi 1 QR
        $this->actingAs($studentOffline->user)
            ->get(route('qr-absen.scan', ['token' => $qrSesi1->token]))
            ->assertOk()
            ->assertSee('Sesi 1 Offline dicatat oleh panitia/petugas di menu Registrasi');

        $this->actingAs($studentOffline->user)
            ->post('/scan-absen', [
                'token' => $qrSesi1->token,
                'latitude' => $gugus1->latitude,
                'longitude' => $gugus1->longitude,
            ])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentOffline->id,
            'session_number' => 1,
        ]);

        // 3b. Mahasiswa ONLINE (Kode B) BERHASIL scan Sesi 1 QR tanpa GPS
        $this->actingAs($studentOnline->user)
            ->post('/scan-absen', ['token' => $qrSesi1->token])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $studentOnline->id,
            'room_id' => $roomB->id,
            'session_number' => 1,
            'status' => Attendance::STATUS_HADIR,
            'notes' => 'Scan QR Absen (ONLINE) Sesi 1 [Bersamaan]',
        ]);

        // 3c. Mahasiswa PSDKU BERHASIL scan Sesi 1 QR tanpa GPS meski ditempatkan di ruangan Kode A
        $this->actingAs($studentPsdku->user)
            ->post('/scan-absen', ['token' => $qrSesi1->token])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $studentPsdku->id,
            'room_id' => $roomA->id,
            'session_number' => 1,
            'status' => Attendance::STATUS_HADIR,
        ]);

        // 3d. Sesi 1 Online QR tetap mematuhi batas waktu -> jika expired ditolak
        $qrSesi1->update(['expires_at' => now()->subMinute()]);
        $lateOnlineUser = User::create([
            'name' => 'Online Telat',
            'username' => 'F5512599991',
            'password' => bcrypt('secret123'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
            'room_id' => $roomB->id,
        ]);
        $lateOnline = Student::create([
            'user_id' => $lateOnlineUser->id,
            'nim' => 'F5512599991',
            'name' => 'Online Telat',
            'room_id' => $roomB->id,
        ]);
        $this->actingAs($lateOnline->user)
            ->post('/scan-absen', ['token' => $qrSesi1->token])
            ->assertRedirect('/scan-absen');
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $lateOnline->id,
            'session_number' => 1,
        ]);

        // 4. Admin membuat QR bersama berwaktu (20 menit) untuk Sesi 2 PKKMB -> OFFLINE & ONLINE bersamaan!
        $this->actingAs($admin)
            ->post('/qr-absen', [
                'scope' => 'all',
                'session_number' => 2,
                'duration_minutes' => 20,
                'require_gps' => 1, // GPS hanya wajib bagi peserta OFFLINE
            ])
            ->assertRedirect();

        $qrSesi2 = AttendanceQrToken::latest('id')->first();
        $this->assertTrue($qrSesi2->isGlobal());
        $this->assertSame(AttendanceQrToken::MODE_HYBRID, $qrSesi2->mode);
        $this->assertTrue($qrSesi2->require_gps);

        // Admin display menampilkan informasi QR bersama
        $this->actingAs($admin)
            ->get(route('qr-absen.display', $qrSesi2))
            ->assertOk()
            ->assertSee('Semua Ruangan (Bersamaan)');

        // 4a. Offline tanpa GPS -> ditolak
        $this->actingAs($studentOffline->user)
            ->post('/scan-absen', ['token' => $qrSesi2->token])
            ->assertRedirect(route('qr-absen.scan', ['token' => $qrSesi2->token]));

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentOffline->id,
            'session_number' => 2,
        ]);

        // 4b. Offline dengan GPS valid di lokasi ruangannya -> BERHASIL & room_id tersimpan sesuai mahasiswa!
        $this->actingAs($studentOffline->user)
            ->post('/scan-absen', [
                'token' => $qrSesi2->token,
                'latitude' => $gugus1->latitude,
                'longitude' => $gugus1->longitude,
            ])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $studentOffline->id,
            'room_id' => $roomA->id,
            'location_id' => $gugus1->id,
            'session_number' => 2,
            'notes' => 'Scan QR Absen (OFFLINE) Sesi 2 [Bersamaan]',
        ]);

        // 4c. Online (Kode B) tanpa GPS -> BERHASIL bersamaan pada QR yang sama!
        $this->actingAs($studentOnline->user)
            ->post('/scan-absen', ['token' => $qrSesi2->token])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $studentOnline->id,
            'room_id' => $roomB->id,
            'session_number' => 2,
            'notes' => 'Scan QR Absen (ONLINE) Sesi 2 [Bersamaan]',
        ]);

        // 4d. PSDKU tanpa GPS -> BERHASIL bersamaan pada QR yang sama!
        $this->actingAs($studentPsdku->user)
            ->post('/scan-absen', ['token' => $qrSesi2->token])
            ->assertRedirect('/scan-absen');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $studentPsdku->id,
            'room_id' => $roomA->id,
            'session_number' => 2,
            'notes' => 'Scan QR Absen (ONLINE) Sesi 2 [Bersamaan]',
        ]);

        // 4e. Endpoint status live Admin menampilkan seluruh peserta lintas ruangan beserta kode ruangan & mode
        $this->actingAs($admin)
            ->getJson(route('qr-absen.status', $qrSesi2))
            ->assertOk()
            ->assertJson(['active' => true, 'scanned_count' => 3])
            ->assertJsonFragment(['nim' => $studentOffline->nim, 'room_code' => 'G1Z1A', 'mode' => 'OFFLINE'])
            ->assertJsonFragment(['nim' => $studentOnline->nim, 'room_code' => 'G1Z1B', 'mode' => 'ONLINE'])
            ->assertJsonFragment(['nim' => $studentPsdku->nim, 'room_code' => 'G1Z1A', 'mode' => 'ONLINE']);

        // 5. Dashboard mahasiswa menampilkan tombol Absen Mandiri saat sesi terbuka (sesi 1 Offline -> Via Petugas Ruangan)
        AttendanceSession::where('activity_id', $activity->id)->update(['is_open' => true]);
        $freshOfflineUser = User::create([
            'name' => 'Offline Fresh Dashboard',
            'username' => 'A1112599992',
            'password' => bcrypt('secret123'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
            'room_id' => $roomA->id,
        ]);
        Student::create([
            'user_id' => $freshOfflineUser->id,
            'nim' => 'A1112599992',
            'name' => 'Offline Fresh Dashboard',
            'room_id' => $roomA->id,
        ]);
        MasterStudent::create([
            'activity_id' => $activity->id,
            'nim' => 'A1112599992',
            'name' => 'Offline Fresh Dashboard',
            'room_id' => $roomA->id,
        ]);

        $this->actingAs($freshOfflineUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Via Petugas Ruangan')
            ->assertSee('Absen Mandiri (Scan Barcode)');
    }

    public function test_attendance_reports_filtering_scoping_print_and_csv_export(): void
    {
        $admin = User::where('username', 'admin')->first();
        $petugas = User::where('username', 'petugas')->first(); // G1Z1A
        $activity = Activity::active()->first();

        $roomA = Room::where('code', 'G1Z1A')->first();
        $roomOther = Room::where('code', 'G2Z1A')->first();

        $studentInRoomA = Student::where('nim', 'A1112510001')->first(); // G1Z1A
        $studentOtherRoom = Student::where('nim', 'F5512510001')->first(); // G2Z1A

        // 1. Mahasiswa diblokir dari semua rute laporan
        $this->actingAs($studentInRoomA->user)->get('/laporan')->assertRedirect('/blocked');
        $this->actingAs($studentInRoomA->user)->get('/laporan/cetak')->assertRedirect('/blocked');
        $this->actingAs($studentInRoomA->user)->get('/laporan/export-csv')->assertRedirect('/blocked');

        // 2. Lengkapi absensi studentInRoomA untuk seluruh sesi (1..max_sessions) agar status = Lengkap
        $maxSessions = min((int) $activity->max_sessions, 4);
        for ($s = 1; $s <= $maxSessions; $s++) {
            Attendance::updateOrCreate(
                [
                    'student_id' => $studentInRoomA->id,
                    'activity_id' => $activity->id,
                    'attendance_date' => today(),
                    'session_number' => $s,
                ],
                [
                    'room_id' => $roomA->id,
                    'status' => Attendance::STATUS_HADIR,
                    'registered_at' => now(),
                ]
            );
        }

        // 3. Admin dapat melihat seluruh peserta lintas ruangan & semua tab laporan
        $this->actingAs($admin)
            ->get('/laporan')
            ->assertOk()
            ->assertSee('Laporan &amp; Rekap Absensi', false)
            ->assertSee($studentInRoomA->nim)
            ->assertSee($studentOtherRoom->nim)
            ->assertSee('Lengkap (Berhak Sertifikat)')
            ->assertSee('Per Sesi')
            ->assertSee('Per Ruangan / Gugus');

        // 4. Filter Admin by status=lengkap & q
        $this->actingAs($admin)
            ->get('/laporan?status=lengkap&q=' . $studentInRoomA->nim)
            ->assertOk()
            ->assertSee($studentInRoomA->nim)
            ->assertDontSee($studentOtherRoom->nim);

        // 5. Halaman cetak laporan (A4 landscape)
        $this->actingAs($admin)
            ->get('/laporan/cetak?room_id=' . $roomA->id)
            ->assertOk()
            ->assertSee('Laporan Rekapitulasi Absensi')
            ->assertSee($studentInRoomA->nim)
            ->assertDontSee($studentOtherRoom->nim);

        // 6. Export CSV Admin (header + BOM UTF-8 + filter room)
        $csvResponse = $this->actingAs($admin)->get('/laporan/export-csv?room_id=' . $roomA->id);
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString($studentInRoomA->nim, $csvContent);
        $this->assertStringContainsString('Lengkap (Berhak Sertifikat)', $csvContent);
        $this->assertStringNotContainsString($studentOtherRoom->nim, $csvContent);

        // 7. Petugas terkunci pada ruangannya (G1Z1A) meski mencoba mengirim ?room_id=<G2Z1A>
        $this->actingAs($petugas)
            ->get('/laporan?room_id=' . $roomOther->id)
            ->assertOk()
            ->assertSee($studentInRoomA->nim)
            ->assertDontSee($studentOtherRoom->nim);

        $petugasCsv = $this->actingAs($petugas)->get('/laporan/export-csv?room_id=' . $roomOther->id);
        $petugasCsv->assertOk();
        $petugasCsvBody = $petugasCsv->streamedContent();
        $this->assertStringContainsString($studentInRoomA->nim, $petugasCsvBody);
        $this->assertStringNotContainsString($studentOtherRoom->nim, $petugasCsvBody);
    }

    public function test_admin_can_customize_certificate_template_and_content(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::where('username', 'admin')->first();
        $petugas = User::where('username', 'petugas')->first();
        $student = Student::where('nim', 'A1112510001')->first();
        $activity = Activity::active()->first();

        // 1. Mahasiswa & Petugas tidak boleh mengatur template sertifikat
        $this->actingAs($student->user)->get('/sertifikat/template')->assertRedirect('/blocked');
        $this->actingAs($petugas)->get('/sertifikat/template')->assertRedirect('/blocked');
        $this->actingAs($petugas)->put(route('sertifikat.template.update', $activity), [])->assertRedirect('/blocked');

        // 2. Admin melihat tombol Atur Template & Isi di halaman /sertifikat dan dapat membuka halaman editor
        $this->actingAs($admin)
            ->get('/sertifikat')
            ->assertOk()
            ->assertSee('Atur Template &amp; Isi', false);

        $this->actingAs($admin)
            ->get(route('sertifikat.template.index', ['activity_id' => $activity->id]))
            ->assertOk()
            ->assertSee('Editor Template &amp; Isi Sertifikat', false)
            ->assertSee('Live Preview (A4 Landscape)');

        // 3. Validasi batas tanda tangan: 1 ditolak (min 2) & 4 ditolak (max 3)
        $this->actingAs($admin)
            ->put(route('sertifikat.template.update', $activity), [
                'theme' => 'modern',
                'primary_color' => '#1e3a8a',
                'accent_color' => '#0ea5e9',
                'signer_count' => 1,
                'signers' => [
                    ['title' => 'Ketua', 'name' => 'Satu'],
                ],
                'institution_name' => 'Panitia Pelaksana PKKMB',
                'title' => 'PIAGAM PENGHARGAAN',
                'intro_text' => 'Dianugerahkan kepada:',
                'role_label' => 'PESERTA TERBAIK',
                'body_text' => 'Isi sertifikat.',
                'sign_city' => 'Kota Palu',
            ])
            ->assertSessionHasErrors(['signer_count', 'signers']);

        $this->actingAs($admin)
            ->put(route('sertifikat.template.update', $activity), [
                'theme' => 'modern',
                'primary_color' => '#1e3a8a',
                'accent_color' => '#0ea5e9',
                'signer_count' => 4,
                'signers' => [
                    ['title' => 'A', 'name' => '1'],
                    ['title' => 'B', 'name' => '2'],
                    ['title' => 'C', 'name' => '3'],
                    ['title' => 'D', 'name' => '4'],
                ],
                'institution_name' => 'Panitia Pelaksana PKKMB',
                'title' => 'PIAGAM PENGHARGAAN',
                'intro_text' => 'Dianugerahkan kepada:',
                'role_label' => 'PESERTA TERBAIK',
                'body_text' => 'Isi sertifikat.',
                'sign_city' => 'Kota Palu',
            ])
            ->assertSessionHasErrors(['signer_count', 'signers']);

        // 4. Admin menyimpan template kustom dengan 3 tanda tangan (maks 3), QR kanan atas, & gambar
        $fakeLogo = \Illuminate\Http\UploadedFile::fake()->create('logo.png', 20, 'image/png');
        $fakeSig1 = \Illuminate\Http\UploadedFile::fake()->create('ttd1.png', 20, 'image/png');
        $fakeSig2 = \Illuminate\Http\UploadedFile::fake()->create('ttd2.png', 20, 'image/png');
        $fakeSig3 = \Illuminate\Http\UploadedFile::fake()->create('ttd3.png', 20, 'image/png');
        $fakeBg = \Illuminate\Http\UploadedFile::fake()->create('bg.png', 50, 'image/png');

        $this->actingAs($admin)
            ->put(route('sertifikat.template.update', $activity), [
                'theme' => 'modern',
                'primary_color' => '#1e3a8a',
                'accent_color' => '#0ea5e9',
                'show_logo' => 1,
                'show_qr' => 1,
                'signer_count' => 3,
                'signers' => [
                    ['title' => 'Rektor', 'name' => 'Prof. Rektor Satu', 'nip' => 'NIP. 197001012000011001'],
                    ['title' => 'Wakil Rektor III', 'name' => 'Dr. Wakil Dua', 'nip' => 'NIP. 197501012002011002'],
                    ['title' => 'Ketua Panitia', 'name' => 'Dr. Contoh Nama', 'nip' => 'NIP. 198001012005011001'],
                ],
                'institution_name' => 'Panitia Pelaksana PKKMB',
                'title' => 'PIAGAM PENGHARGAAN',
                'number_prefix' => 'No. Sertifikat:',
                'number_pattern' => '{seq}/PAN-PKKMB/{year}',
                'intro_text' => 'Dianugerahkan kepada:',
                'role_label' => 'PESERTA TERBAIK',
                'body_text' => 'Telah menuntaskan ({sesi_hadir}) sebagai {peran} pada {kegiatan} atas nama {nama}.',
                'sign_city' => 'Kota Palu',
                'qr_title' => 'Cek Keaslian',
                'qr_note' => 'Pindai QR ini.',
                'logo_image' => $fakeLogo,
                'signature_images' => [$fakeSig1, $fakeSig2, $fakeSig3],
                'background_image' => $fakeBg,
            ])
            ->assertRedirect(route('sertifikat.template.index', ['activity_id' => $activity->id]));

        $template = \App\Models\CertificateTemplate::where('activity_id', $activity->id)->first();
        $this->assertNotNull($template);
        $this->assertSame('modern', $template->theme);
        $this->assertSame(3, $template->signer_count);
        $this->assertSame('PIAGAM PENGHARGAAN', $template->title);
        $this->assertNotNull($template->logo_path);
        $this->assertNotNull($template->background_image_path);
        $this->assertCount(3, $template->signerSlots(false));
        $this->assertNotNull($template->signers[0]['image_path']);
        $this->assertNotNull($template->signers[1]['image_path']);
        $this->assertNotNull($template->signers[2]['image_path']);

        // 5. Pratinjau penuh menampilkan QR pojok kanan atas & 3 tanda tangan (col-4)
        $this->actingAs($admin)
            ->get(route('sertifikat.template.preview', $activity))
            ->assertOk()
            ->assertSee('MODE PRATINJAU TEMPLATE')
            ->assertSee('theme-modern')
            ->assertSee('cert-qr-corner')
            ->assertSee('col-4 text-center')
            ->assertSee('Panitia Pelaksana PKKMB')
            ->assertSee('PIAGAM PENGHARGAAN')
            ->assertSee('PESERTA TERBAIK')
            ->assertSee('Prof. Rektor Satu')
            ->assertSee('Dr. Wakil Dua')
            ->assertSee('Dr. Contoh Nama')
            ->assertSee('NIP. 198001012005011001');

        // 6. Ubah ke 2 tanda tangan -> hanya 2 kolom (col-6) yang dicetak
        $this->actingAs($admin)
            ->put(route('sertifikat.template.update', $activity), [
                'theme' => 'modern',
                'primary_color' => '#1e3a8a',
                'accent_color' => '#0ea5e9',
                'show_logo' => 1,
                'show_qr' => 1,
                'signer_count' => 2,
                'signers' => [
                    ['title' => 'Wakil Rektor III', 'name' => 'Dr. Wakil Dua', 'nip' => 'NIP. 197501012002011002'],
                    ['title' => 'Ketua Panitia', 'name' => 'Dr. Contoh Nama', 'nip' => 'NIP. 198001012005011001'],
                    ['title' => 'Koordinator', 'name' => 'Slot Ketiga Nonaktif', 'nip' => null],
                ],
                'institution_name' => 'Panitia Pelaksana PKKMB',
                'title' => 'PIAGAM PENGHARGAAN',
                'number_prefix' => 'No. Sertifikat:',
                'number_pattern' => '{seq}/PAN-PKKMB/{year}',
                'intro_text' => 'Dianugerahkan kepada:',
                'role_label' => 'PESERTA TERBAIK',
                'body_text' => 'Telah menuntaskan ({sesi_hadir}) sebagai {peran} pada {kegiatan} atas nama {nama}.',
                'sign_city' => 'Kota Palu',
            ])
            ->assertRedirect(route('sertifikat.template.index', ['activity_id' => $activity->id]));

        $this->actingAs($admin)
            ->get(route('sertifikat.template.preview', $activity))
            ->assertOk()
            ->assertSee('col-6 text-center')
            ->assertSee('Dr. Wakil Dua')
            ->assertSee('Dr. Contoh Nama')
            ->assertDontSee('Slot Ketiga Nonaktif');

        // 7. Terbitkan sertifikat mahasiswa hadir lengkap -> nomor & isi mengikuti template kustom!
        $maxSessions = min((int) $activity->max_sessions, 4);
        for ($s = 1; $s <= $maxSessions; $s++) {
            Attendance::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'activity_id' => $activity->id,
                    'attendance_date' => today(),
                    'session_number' => $s,
                ],
                [
                    'room_id' => $student->room_id,
                    'status' => Attendance::STATUS_HADIR,
                    'registered_at' => now(),
                ]
            );
        }

        $this->actingAs($admin)
            ->get(route('sertifikat.show', [$activity, $student->nim]))
            ->assertOk()
            ->assertSee('PIAGAM PENGHARGAAN')
            ->assertSee('Dianugerahkan kepada:')
            ->assertSee('PESERTA TERBAIK')
            ->assertSee('Dr. Contoh Nama')
            ->assertSee('/PAN-PKKMB/');

        // 6. Reset template ke default -> kembali ke SERTIFIKAT & classic
        $this->actingAs($admin)
            ->post(route('sertifikat.template.reset', $activity))
            ->assertRedirect(route('sertifikat.template.index', ['activity_id' => $activity->id]));

        $this->assertDatabaseMissing('certificate_templates', ['activity_id' => $activity->id]);
        $this->actingAs($admin)
            ->get(route('sertifikat.template.preview', $activity))
            ->assertOk()
            ->assertSee('theme-classic')
            ->assertSee('SERTIFIKAT');

        // 8. Input nomor langsung tanpa {seq} (mis. 0001/KMHS-UNTAD/PRESTASI/2026) otomatis berurutan
        $literalTemplate = new \App\Models\CertificateTemplate([
            'number_pattern' => '0001/KMHS-UNTAD/PRESTASI/2026',
        ]);
        $this->assertSame('0001/KMHS-UNTAD/PRESTASI/2026', $literalTemplate->formatCertificateNumber($activity, 1));
        $this->assertSame('0002/KMHS-UNTAD/PRESTASI/2026', $literalTemplate->formatCertificateNumber($activity, 2));
        $this->assertSame('0010/KMHS-UNTAD/PRESTASI/2026', $literalTemplate->formatCertificateNumber($activity, 10));

        $this->actingAs($admin)
            ->put(route('sertifikat.template.update', $activity), [
                'theme' => 'classic',
                'primary_color' => '#123456',
                'accent_color' => '#c99d3b',
                'show_logo' => 1,
                'show_qr' => 1,
                'signer_count' => 2,
                'signers' => [
                    ['title' => 'Wakil Rektor III', 'name' => 'Dr. Wakil'],
                    ['title' => 'Ketua Panitia', 'name' => 'Ketua'],
                ],
                'institution_name' => 'Kemahasiswaan Universitas Tadulako',
                'title' => 'SERTIFIKAT',
                'number_prefix' => 'Nomor:',
                'number_pattern' => '0001/KMHS-UNTAD/PRESTASI/2026',
                'intro_text' => 'Diberikan kepada:',
                'role_label' => 'PESERTA',
                'body_text' => 'Atas partisipasi pada {kegiatan}.',
                'sign_city' => 'Palu',
            ])
            ->assertRedirect(route('sertifikat.template.index', ['activity_id' => $activity->id]));

        $this->actingAs($admin)
            ->get(route('sertifikat.template.preview', $activity))
            ->assertOk()
            ->assertSee('0001/KMHS-UNTAD/PRESTASI/2026');

        // 9. Pastikan sertifikat mahasiswa yang SUDAH terbit ikut berubah di akun mahasiswa (/sertifikat & /cetak)
        $this->actingAs($student->user)
            ->get('/sertifikat')
            ->assertOk()
            ->assertSee('0001/KMHS-UNTAD/PRESTASI/2026');

        $this->actingAs($student->user)
            ->get(route('sertifikat.show', [$activity, $student->nim]))
            ->assertOk()
            ->assertSee('0001/KMHS-UNTAD/PRESTASI/2026');
    }

    public function test_per_activity_master_data_controls_participation_reports_certificates_and_attendance(): void
    {
        $admin = User::where('username', 'admin')->first();
        $pkkmb = Activity::active()->first(); // Seeded PKKMB 2025
        $studentA = Student::where('nim', 'A1112510001')->first(); // Terdaftar di PKKMB
        $studentB = Student::where('nim', 'F5512510001')->first(); // Terdaftar di PKKMB

        // Buat kegiatan ke-2 (prestasi, 1 sesi) dan aktifkan
        $pkkmb->update(['is_active' => false]);
        $prestasi = Activity::create([
            'name' => 'Prestasi 2026',
            'slug' => 'prestasi-2026',
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
            'max_sessions' => 1,
            'is_active' => true,
        ]);
        AttendanceSession::create([
            'activity_id' => $prestasi->id,
            'session_number' => 1,
            'name' => 'Sesi Utama',
            'session_date' => today()->toDateString(),
            'is_open' => true,
        ]);

        // 1. Import CSV ke kegiatan 'prestasi' HANYA memuat studentA (studentB TIDAK ikut prestasi!)
        $csv = "nim,nama,no_hp,fakultas,prodi,ruangan\n"
            . "{$studentA->nim},{$studentA->name},{$studentA->phone},A,Pendidikan Bahasa dan Sastra Indonesia,G1Z1A\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('prestasi.csv', $csv);

        $this->actingAs($admin)
            ->post(route('master-students.import'), [
                'activity_id' => $prestasi->id,
                'file' => $file,
            ])
            ->assertRedirect(route('master-students.index', ['activity_id' => $prestasi->id]));

        // Data master PKKMB TIDAK tertimpa / terhapus!
        $this->assertTrue($studentA->isRegisteredForActivity($pkkmb));
        $this->assertTrue($studentB->isRegisteredForActivity($pkkmb));
        $this->assertTrue($studentA->isRegisteredForActivity($prestasi));
        $this->assertFalse($studentB->isRegisteredForActivity($prestasi));

        // 2. Halaman /data-master menampilkan peserta terpisah sesuai kegiatan dipilih
        $this->actingAs($admin)
            ->get(route('master-students.index', ['activity_id' => $prestasi->id]))
            ->assertOk()
            ->assertSee($studentA->nim)
            ->assertDontSee($studentB->nim);

        $this->actingAs($admin)
            ->get(route('master-students.index', ['activity_id' => $pkkmb->id]))
            ->assertOk()
            ->assertSee($studentA->nim)
            ->assertSee($studentB->nim);

        // 3. studentB (tidak terdaftar di prestasi) ditolak di Registrasi, QR, dan Request Absen
        $this->actingAs($admin)
            ->post('/registrasi', ['nim' => $studentB->nim, 'session_number' => 1])
            ->assertRedirect('/registrasi');
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentB->id,
            'activity_id' => $prestasi->id,
        ]);

        $qrPrestasi = AttendanceQrToken::create([
            'activity_id' => $prestasi->id,
            'scope' => 'room',
            'room_id' => $studentB->room_id,
            'session_number' => 1,
            'mode' => Room::MODE_ONLINE,
            'token' => 'prestasi-only-token-123',
            'duration_minutes' => 15,
            'require_gps' => false,
            'expires_at' => now()->addMinutes(15),
        ]);
        $this->actingAs($studentB->user)
            ->post('/scan-absen', ['token' => $qrPrestasi->token])
            ->assertRedirect('/scan-absen');
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentB->id,
            'activity_id' => $prestasi->id,
        ]);

        $this->actingAs($studentB->user)
            ->post('/request-absen', [
                'request_date' => today()->toDateString(),
                'session_number' => 1,
                'type' => AttendanceRequest::TYPE_IZIN,
                'reason' => 'Izin mengikuti acara keluarga.',
            ]);
        $this->assertDatabaseMissing('attendance_requests', [
            'student_id' => $studentB->id,
            'activity_id' => $prestasi->id,
        ]);

        // 4. Dashboard studentB menampilkan status Tidak Terdaftar
        $this->actingAs($studentB->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Tidak Terdaftar di Prestasi 2026')
            ->assertDontSee('Absen Mandiri (Scan Barcode)');

        // 5. Laporan 'prestasi' hanya memuat studentA; laporan 'PKKMB' memuat studentA & studentB
        $this->actingAs($admin)
            ->get('/laporan?activity_id=' . $prestasi->id)
            ->assertOk()
            ->assertSee($studentA->nim)
            ->assertDontSee($studentB->nim);

        $this->actingAs($admin)
            ->get('/laporan?activity_id=' . $pkkmb->id)
            ->assertOk()
            ->assertSee($studentA->nim)
            ->assertSee($studentB->nim);

        // 6. Sertifikat 'prestasi' hanya untuk studentA; studentB hanya melihat PKKMB di /sertifikat & ditolak cetak prestasi
        $this->actingAs($admin)
            ->get('/sertifikat?activity_id=' . $prestasi->id)
            ->assertOk()
            ->assertSee($studentA->nim)
            ->assertDontSee($studentB->nim);

        $this->actingAs($studentB->user)
            ->get('/sertifikat')
            ->assertOk()
            ->assertSee('PKKMB 2025')
            ->assertDontSee('Prestasi 2026');

        $this->actingAs($studentB->user)
            ->get(route('sertifikat.show', [$prestasi, $studentB->nim]))
            ->assertRedirect(route('sertifikat.index'));
    }
}
