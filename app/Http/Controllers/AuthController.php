<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Faculty;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\RoomAssignmentService;
use App\Services\StudentDataMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly StudentDataMatcher $matcher,
        private readonly RoomAssignmentService $roomAssignment,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'title' => 'Login Sistem',
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username atau NIM harus diisi.',
            'password.required' => 'Password harus diisi.',
        ]);

        $user = User::where('username', $credentials['username'])->first();

        if (! $user) {
            return back()
                ->withInput($request->only('username'))
                ->with('swal', [
                    'title' => 'Upsss!',
                    'text' => 'Username atau NIM tidak ditemukan.',
                    'icon' => 'error',
                ]);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('username'))
                ->with('swal', [
                    'title' => 'Upsss!',
                    'text' => 'Password salah.',
                    'icon' => 'error',
                ]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('username'))
                ->with('swal', [
                    'title' => 'Upsss!',
                    'text' => 'Akun belum aktif. Silakan hubungi administrator.',
                    'icon' => 'error',
                ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showSignup(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.signup', [
            'title' => 'Daftar Peserta',
            'faculties' => Faculty::with('studyPrograms')->orderBy('code')->get(),
            'studyPrograms' => StudyProgram::with('faculty')->orderBy('name')->get(),
            'rooms' => Room::orderBy('code')->get(),
        ]);
    }

    public function signup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:20', 'unique:users,username', 'unique:students,nim'],
            'name' => ['required', 'string', 'max:255'],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'exists:study_programs,id'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'nim.required' => 'NIM harus diisi.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'name.required' => 'Nama lengkap harus diisi.',
            'phone.required' => 'Nomor HP harus diisi untuk pencocokan data master.',
            'password.required' => 'Password harus diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $matchResult = DB::transaction(function () use ($validated) {
            $nim = $this->matcher->normalizeNim($validated['nim']);
            $activeActivity = Activity::active()->latest('id')->first();
            $assignedRoom = $this->roomAssignment->assignRoomForNim(
                $nim,
                $activeActivity?->id,
                null,
                ! empty($validated['faculty_id']) ? (int) $validated['faculty_id'] : null,
                ! empty($validated['study_program_id']) ? (int) $validated['study_program_id'] : null
            );

            $user = User::create([
                'name' => trim($validated['name']),
                'username' => $nim,
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_MAHASISWA,
                'is_active' => true,
                'room_id' => $assignedRoom?->id,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'nim' => $nim,
                'name' => trim($validated['name']),
                'faculty_id' => $validated['faculty_id'] ?? null,
                'study_program_id' => $validated['study_program_id'] ?? null,
                'room_id' => $assignedRoom?->id,
                'phone' => trim($validated['phone']),
                'scheduled_date' => $assignedRoom?->schedule_date ?? now()->toDateString(),
            ]);

            return $this->matcher->verifyAndSyncStudent($student);
        });

        if ($matchResult['matched']) {
            return redirect()->route('login')->with('swal', [
                'title' => 'Berhasil & Terverifikasi!',
                'text' => 'Akun berhasil dibuat dan data NIM, Nama, serta No. HP cocok dengan data master. Silakan login untuk mencetak ID Card.',
                'icon' => 'success',
            ]);
        }

        return redirect()->route('login')->with('swal', [
            'title' => 'Akun Dibuat (Data Belum Cocok)',
            'text' => 'Akun dibuat, namun ' . $matchResult['notes'] . ' Anda belum dapat mencetak ID Card sebelum data diperbaiki/cocok.',
            'icon' => 'warning',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('swal', [
            'title' => 'Good job!',
            'text' => 'Berhasil Logout.',
            'icon' => 'success',
        ]);
    }

    public function blocked(): View
    {
        return view('auth.blocked');
    }
}
