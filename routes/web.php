<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRequestController;
use App\Http\Controllers\AttendanceSessionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CertificateTemplateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MasterStudentController;
use App\Http\Controllers\QrAttendanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Public Landing Page & Verifikasi Sertifikat (QR Scan)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sertifikat/verifikasi/{token}', [CertificateController::class, 'verify'])->name('sertifikat.verify');

// Auth Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::get('/signup', [AuthController::class, 'showSignup'])->name('signup');
Route::post('/signup', [AuthController::class, 'signup'])->name('signup.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/blocked', [AuthController::class, 'blocked'])->name('blocked');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Request Absen Susulan / Izin / Sakit (Maks 4 kali per mahasiswa)
    Route::get('/request-absen', [AttendanceRequestController::class, 'index'])->name('request-absen.index');
    Route::delete('/request-absen/{attendanceRequest}', [AttendanceRequestController::class, 'destroy'])->name('request-absen.destroy');

    // Sertifikat Peserta (Hanya bagi yang hadir lengkap di semua sesi kegiatan)
    Route::get('/sertifikat', [CertificateController::class, 'index'])->name('sertifikat.index');
    Route::get('/sertifikat/cetak/{activity}/{nim}', [CertificateController::class, 'show'])->name('sertifikat.show');

    // ID Card per NIM (Admin & Mahasiswa sendiri — wajib terverifikasi / data cocok)
    Route::get('/mahasiswa/idcard/{nim}', [StudentController::class, 'idCardByNim'])->name('mahasiswa.idcard.nim');

    // Mahasiswa Self-Service (absen wajib melalui Scan QR aktif dari panitia — tidak boleh input manual)
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/mahasiswa/profil', [StudentController::class, 'profile'])->name('mahasiswa.profil');
        Route::put('/mahasiswa/profil', [StudentController::class, 'updateProfileAndRematch'])->name('mahasiswa.profil.update');
        Route::post('/mahasiswa/upload-berkas', [StudentController::class, 'uploadDocuments'])->name('mahasiswa.upload');
        Route::post('/request-absen', [AttendanceRequestController::class, 'store'])->name('request-absen.store');

        // Scan QR Absen dari Panitia
        Route::get('/scan-absen', [QrAttendanceController::class, 'scan'])->name('qr-absen.scan');
        Route::post('/scan-absen', [QrAttendanceController::class, 'checkin'])->name('qr-absen.checkin');
    });

    // Admin & Petugas: Registrasi / Presensi (Sesi 1..4), Generate QR Absen Berwaktu, Daftar Teregistrasi & Approval Request Absen
    Route::middleware('role:admin,petugas')->group(function () {
        Route::get('/registrasi', [AttendanceController::class, 'index'])->name('registrasi.index');
        Route::post('/registrasi', [AttendanceController::class, 'store'])->name('registrasi.store');

        Route::get('/qr-absen', [QrAttendanceController::class, 'manage'])->name('qr-absen.manage');
        Route::post('/qr-absen', [QrAttendanceController::class, 'store'])->name('qr-absen.store');
        Route::get('/qr-absen/{qrToken}/display', [QrAttendanceController::class, 'display'])->name('qr-absen.display');
        Route::get('/qr-absen/{qrToken}/status', [QrAttendanceController::class, 'status'])->name('qr-absen.status');
        Route::patch('/qr-absen/{qrToken}/revoke', [QrAttendanceController::class, 'revoke'])->name('qr-absen.revoke');

        Route::get('/mahasiswa/teregistrasi', [StudentController::class, 'registered'])->name('mahasiswa.registered');
        Route::post('/request-absen/{attendanceRequest}/approve', [AttendanceRequestController::class, 'approve'])->name('request-absen.approve');
        Route::post('/request-absen/{attendanceRequest}/reject', [AttendanceRequestController::class, 'reject'])->name('request-absen.reject');

        // Laporan & Rekap Absensi (Petugas terkunci pada ruangannya)
        Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/cetak', [ReportController::class, 'print'])->name('laporan.print');
        Route::get('/laporan/export-csv', [ReportController::class, 'exportCsv'])->name('laporan.export-csv');
    });

    // Admin Only Routes
    Route::middleware('role:admin')->group(function () {
        // Data Master Mahasiswa (untuk Data Matching & Import)
        Route::get('/data-master', [MasterStudentController::class, 'index'])->name('master-students.index');
        Route::get('/data-master/template', [MasterStudentController::class, 'downloadTemplate'])->name('master-students.template');
        Route::post('/data-master/import', [MasterStudentController::class, 'import'])->name('master-students.import');
        Route::delete('/data-master/hapus-semua', [MasterStudentController::class, 'destroyAll'])->name('master-students.destroy-all');
        Route::post('/data-master', [MasterStudentController::class, 'store'])->name('master-students.store');
        Route::put('/data-master/{masterStudent}', [MasterStudentController::class, 'update'])->name('master-students.update');
        Route::delete('/data-master/{masterStudent}', [MasterStudentController::class, 'destroy'])->name('master-students.destroy');
        Route::post('/data-master/rematch-all', [MasterStudentController::class, 'rematchAll'])->name('master-students.rematch-all');

        // Mahasiswa CRUD & Bulk ID Card
        Route::get('/mahasiswa', [StudentController::class, 'index'])->name('mahasiswa.index');
        Route::post('/mahasiswa', [StudentController::class, 'store'])->name('mahasiswa.store');
        Route::put('/mahasiswa/{student}', [StudentController::class, 'update'])->name('mahasiswa.update');
        Route::post('/mahasiswa/{student}/rematch', [StudentController::class, 'rematch'])->name('mahasiswa.rematch');
        Route::delete('/mahasiswa/{student}', [StudentController::class, 'destroy'])->name('mahasiswa.destroy');
        Route::post('/mahasiswa/idcard-prodi', [StudentController::class, 'idCardByProdi'])->name('mahasiswa.idcard.prodi');
        Route::post('/mahasiswa/reset-passwords', [StudentController::class, 'resetPasswordsByPhone'])->name('mahasiswa.reset-passwords');

        // Kegiatan CRUD
        Route::get('/kegiatan', [ActivityController::class, 'index'])->name('kegiatan.index');
        Route::post('/kegiatan', [ActivityController::class, 'store'])->name('kegiatan.store');
        Route::put('/kegiatan/{activity}', [ActivityController::class, 'update'])->name('kegiatan.update');
        Route::delete('/kegiatan/{activity}', [ActivityController::class, 'destroy'])->name('kegiatan.destroy');

        // Sesi Absen Dinamis (Maks 4 Sesi per Kegiatan)
        Route::get('/sesi-absen', [AttendanceSessionController::class, 'index'])->name('sesi-absen.index');
        Route::post('/sesi-absen', [AttendanceSessionController::class, 'store'])->name('sesi-absen.store');
        Route::put('/sesi-absen/{attendanceSession}', [AttendanceSessionController::class, 'update'])->name('sesi-absen.update');
        Route::patch('/sesi-absen/{attendanceSession}/toggle', [AttendanceSessionController::class, 'toggle'])->name('sesi-absen.toggle');
        Route::delete('/sesi-absen/{attendanceSession}', [AttendanceSessionController::class, 'destroy'])->name('sesi-absen.destroy');

        // Lokasi Kegiatan (Gugus 1, Gugus 2, dst)
        Route::get('/lokasi', [LocationController::class, 'index'])->name('lokasi.index');
        Route::post('/lokasi', [LocationController::class, 'store'])->name('lokasi.store');
        Route::put('/lokasi/{location}', [LocationController::class, 'update'])->name('lokasi.update');
        Route::delete('/lokasi/{location}', [LocationController::class, 'destroy'])->name('lokasi.destroy');

        // Ruangan & Kelas CRUD + Distribusi Otomatis Akhir NIM
        Route::get('/ruangan', [RoomController::class, 'index'])->name('ruangan.index');
        Route::post('/ruangan', [RoomController::class, 'store'])->name('ruangan.store');
        Route::post('/ruangan/distribusikan-ulang', [RoomController::class, 'redistribute'])->name('ruangan.redistribute');
        Route::put('/ruangan/{room}', [RoomController::class, 'update'])->name('ruangan.update');
        Route::delete('/ruangan/{room}', [RoomController::class, 'destroy'])->name('ruangan.destroy');

        // Management User (Admin & Petugas)
        Route::get('/management-user', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/management-user/{user}', [UserManagementController::class, 'show'])->name('users.show');
        Route::post('/management-user', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/management-user/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/management-user/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/management-user/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        // Template & Isi Sertifikat Dinamis (Per Kegiatan)
        Route::get('/sertifikat/template', [CertificateTemplateController::class, 'index'])->name('sertifikat.template.index');
        Route::put('/sertifikat/template/{activity}', [CertificateTemplateController::class, 'update'])->name('sertifikat.template.update');
        Route::post('/sertifikat/template/{activity}/reset', [CertificateTemplateController::class, 'reset'])->name('sertifikat.template.reset');
        Route::get('/sertifikat/template/{activity}/preview', [CertificateTemplateController::class, 'preview'])->name('sertifikat.template.preview');
    });
});
