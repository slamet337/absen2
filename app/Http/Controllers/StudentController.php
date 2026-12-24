<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Faculty;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\QrCodeService;
use App\Services\RoomAssignmentService;
use App\Services\StudentDataMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
        private readonly StudentDataMatcher $matcher,
        private readonly RoomAssignmentService $roomAssignment,
    ) {}

    public function index(): View
    {
        $students = Student::with(['faculty', 'studyProgram', 'room'])
            ->orderBy('nim')
            ->get();

        return view('admin.mahasiswa.index', [
            'title' => 'Mahasiswa',
            'mhs' => $students,
            'prodi' => StudyProgram::with('faculty')->orderBy('name')->get(),
            'faculties' => Faculty::orderBy('code')->get(),
            'rooms' => Room::orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:20', 'unique:users,username', 'unique:students,nim'],
            'name' => ['required', 'string', 'max:255'],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'exists:study_programs,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'phone' => ['nullable', 'string', 'max:20'],
            'scheduled_date' => ['nullable', 'date'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $nim = $this->matcher->normalizeNim($validated['nim']);
        $roomId = $validated['room_id'] ?? null;

        if ($roomId) {
            $chosenRoom = Room::find($roomId);
            if ($chosenRoom && $chosenRoom->isFull()) {
                return back()->with('swal', [
                    'title' => 'Kuota Ruangan Penuh!',
                    'text' => "Ruangan {$chosenRoom->code} sudah penuh ({$chosenRoom->capacity}/{$chosenRoom->capacity}). Kosongkan pilihan ruangan agar sistem menempatkan otomatis.",
                    'icon' => 'error',
                ]);
            }
        } else {
            $activeActivity = Activity::active()->latest('id')->first();
            $autoRoom = $this->roomAssignment->assignRoomForNim(
                $nim,
                $activeActivity?->id,
                null,
                ! empty($validated['faculty_id']) ? (int) $validated['faculty_id'] : null,
                ! empty($validated['study_program_id']) ? (int) $validated['study_program_id'] : null
            );
            $roomId = $autoRoom?->id;
        }

        DB::transaction(function () use ($validated, $nim, $roomId) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $nim,
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_MAHASISWA,
                'is_active' => true,
                'room_id' => $roomId,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'nim' => $nim,
                'name' => $validated['name'],
                'faculty_id' => $validated['faculty_id'] ?? null,
                'study_program_id' => $validated['study_program_id'] ?? null,
                'room_id' => $roomId,
                'phone' => $validated['phone'] ?? null,
                'scheduled_date' => $validated['scheduled_date'] ?? now()->toDateString(),
            ]);

            $this->matcher->verifyAndSyncStudent($student);
        });

        return redirect()->route('mahasiswa.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Data mahasiswa berhasil ditambahkan.',
            'icon' => 'success',
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'exists:study_programs,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'phone' => ['nullable', 'string', 'max:20'],
            'scheduled_date' => ['nullable', 'date'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($student, $validated) {
            $student->update([
                'name' => $validated['name'],
                'faculty_id' => $validated['faculty_id'] ?? null,
                'study_program_id' => $validated['study_program_id'] ?? null,
                'room_id' => $validated['room_id'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'scheduled_date' => $validated['scheduled_date'] ?? null,
            ]);

            $userUpdate = [
                'name' => $validated['name'],
                'room_id' => $validated['room_id'] ?? null,
            ];

            if (! empty($validated['password'])) {
                $userUpdate['password'] = Hash::make($validated['password']);
            }

            $student->user()->update($userUpdate);

            $this->matcher->verifyAndSyncStudent($student->fresh());
        });

        return redirect()->route('mahasiswa.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Data mahasiswa berhasil diperbarui dan dicocokkan ulang.',
            'icon' => 'success',
        ]);
    }

    public function rematch(Student $student): RedirectResponse
    {
        $result = $this->matcher->verifyAndSyncStudent($student);

        return redirect()->route('mahasiswa.index')->with('swal', [
            'title' => $result['matched'] ? 'Data Cocok!' : 'Data Belum Cocok',
            'text' => $result['notes'],
            'icon' => $result['matched'] ? 'success' : 'warning',
        ]);
    }

    public function destroy(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student) {
            if ($student->photo_path) {
                Storage::disk('public')->delete($student->photo_path);
            }
            if ($student->statement_pdf_path) {
                Storage::disk('public')->delete($student->statement_pdf_path);
            }
            $student->user()->delete();
        });

        return redirect()->route('mahasiswa.index')->with('swal', [
            'title' => 'Terhapus!',
            'text' => 'Data mahasiswa berhasil dihapus.',
            'icon' => 'success',
        ]);
    }

    public function profile(Request $request): View
    {
        $student = $request->user()->student()->with(['faculty', 'studyProgram', 'room.location', 'room.activity'])->firstOrFail();
        $activeActivity = Activity::active()->latest('id')->first();

        return view('mahasiswa.profil', [
            'title' => 'Profil Saya',
            'student' => $student,
            'link' => $student->room?->meeting_link,
            'activeActivity' => $activeActivity,
            'requiresStatementPdf' => (bool) ($activeActivity?->requires_statement_pdf ?? false),
            'isPsdkuOnlineOnly' => $student->isPsdkuOnlineOnly($activeActivity),
            'rotationSchedule' => $student->room ? $student->room->rotationSchedule($activeActivity, $student) : [],
            'todayMode' => $student->room ? $student->room->modeToday($activeActivity, $student) : null,
            'shiftGroup' => $student->room?->resolvedShiftGroup(),
        ]);
    }

    public function updateProfileAndRematch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama lengkap harus diisi.',
            'phone.required' => 'Nomor HP harus diisi.',
        ]);

        $student = $request->user()->student()->firstOrFail();

        $student->update([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
        ]);
        $student->user()->update(['name' => trim($validated['name'])]);

        $result = $this->matcher->verifyAndSyncStudent($student->fresh());

        return redirect()->route('mahasiswa.profil')->with('swal', [
            'title' => $result['matched'] ? 'Verifikasi Berhasil!' : 'Data Masih Belum Cocok',
            'text' => $result['notes'],
            'icon' => $result['matched'] ? 'success' : 'warning',
        ]);
    }

    public function uploadDocuments(Request $request): RedirectResponse
    {
        $request->validate([
            'file_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
            'file_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'file_gambar.image' => 'File foto harus berupa gambar (jpg, jpeg, png, gif).',
            'file_gambar.max' => 'Ukuran foto maksimal 2MB.',
            'file_pdf.mimes' => 'Surat pernyataan harus berformat PDF.',
            'file_pdf.max' => 'Ukuran file PDF maksimal 5MB.',
        ]);

        if (! $request->hasFile('file_gambar') && ! $request->hasFile('file_pdf')) {
            return back()->with('swal', [
                'title' => 'Perhatian!',
                'text' => 'Pilih minimal satu file (Foto atau PDF) untuk diupload.',
                'icon' => 'warning',
            ]);
        }

        $student = $request->user()->student()->firstOrFail();
        $updates = [];

        if ($request->hasFile('file_gambar')) {
            if ($student->photo_path) {
                Storage::disk('public')->delete($student->photo_path);
            }
            $ext = $request->file('file_gambar')->getClientOriginalExtension();
            $fileName = 'foto_' . $student->nim . '_' . time() . '.' . $ext;
            $updates['photo_path'] = $request->file('file_gambar')->storeAs('uploads/gambar', $fileName, 'public');
        }

        if ($request->hasFile('file_pdf')) {
            if ($student->statement_pdf_path) {
                Storage::disk('public')->delete($student->statement_pdf_path);
            }
            $fileName = 'pdf_' . $student->nim . '_' . time() . '.pdf';
            $updates['statement_pdf_path'] = $request->file('file_pdf')->storeAs('uploads/pdf', $fileName, 'public');
        }

        $student->update($updates);

        return redirect()->route('mahasiswa.profil')->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Berkas berhasil diupload.',
            'icon' => 'success',
        ]);
    }

    public function idCardByNim(Request $request, string $nim): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isMahasiswa() && strtoupper($user->username) !== strtoupper($nim)) {
            return redirect()->route('blocked');
        }

        $student = Student::with(['faculty', 'studyProgram', 'room'])
            ->where('nim', strtoupper($nim))
            ->firstOrFail();

        if (! $student->canPrintIdCard()) {
            $reason = $student->verification_notes ?: 'Data NIM, Nama, dan Nomor HP tidak cocok dengan data master resmi.';
            $targetRoute = $user->isMahasiswa() ? 'mahasiswa.profil' : 'mahasiswa.index';

            return redirect()->route($targetRoute)->with('swal', [
                'title' => 'ID Card Tidak Tersedia!',
                'text' => 'Tidak dapat mencetak ID Card karena data belum terverifikasi: ' . $reason,
                'icon' => 'error',
            ]);
        }

        return $this->renderIdCards(collect([$student]));
    }

    public function idCardByProdi(Request $request): View|RedirectResponse
    {
        $studyProgramId = $request->input('study_program_id');

        if (empty($studyProgramId)) {
            return redirect()->route('mahasiswa.index')->with('swal', [
                'title' => 'Upss!',
                'text' => 'Program Studi kosong, silakan pilih Program Studi terlebih dahulu.',
                'icon' => 'error',
            ]);
        }

        $students = Student::with(['faculty', 'studyProgram', 'room'])
            ->where('study_program_id', $studyProgramId)
            ->where('is_verified', true)
            ->orderBy('nim')
            ->get();

        if ($students->isEmpty()) {
            return redirect()->route('mahasiswa.index')->with('swal', [
                'title' => 'Info',
                'text' => 'Tidak ada mahasiswa terverifikasi (data cocok) pada Program Studi tersebut.',
                'icon' => 'info',
            ]);
        }

        return $this->renderIdCards($students);
    }

    private function renderIdCards($students): View
    {
        $activeActivity = Activity::active()->latest('id')->first();

        $cards = $students->map(function (Student $student) {
            return [
                'nim' => $student->nim,
                'nama' => $student->name,
                'prodi' => $student->studyProgram?->name ?? '-',
                'fakultas' => $student->faculty?->name ?? '-',
                'ruangan' => $student->room?->code ?? '-',
                'gugus' => $student->room?->location?->name ?? $student->room?->gugus ?? '-',
                'qrcode' => $this->qrCodeService->generateDataUri($student->nim),
            ];
        });

        return view('idcard.print', [
            'mhs' => $cards,
            'activityName' => $activeActivity?->name ?? 'PKKMB 2025',
        ]);
    }

    public function registered(Request $request): View
    {
        $user = $request->user();
        $activeActivity = Activity::active()->latest('id')->first();

        $query = Attendance::with(['student.faculty', 'student.studyProgram', 'room', 'activity', 'recorder'])
            ->latest('registered_at');

        if ($activeActivity) {
            $query->where('activity_id', $activeActivity->id);
        }

        if ($user->isPetugas() && $user->room_id) {
            $query->where('room_id', $user->room_id);
        }

        return view('admin.mahasiswa.registed', [
            'title' => 'Mahasiswa Teregistrasi',
            'attendances' => $query->get(),
            'activeActivity' => $activeActivity,
        ]);
    }

    public function resetPasswordsByPhone(): RedirectResponse
    {
        $updated = 0;

        Student::with('user')->chunkById(100, function ($students) use (&$updated) {
            foreach ($students as $student) {
                $digits = preg_replace('/\D/', '', (string) $student->phone);
                if (strlen($digits) < 4 || ! $student->user) {
                    continue;
                }
                $last4 = substr($digits, -4);
                $student->user->update([
                    'password' => Hash::make($last4),
                ]);
                $updated++;
            }
        });

        return redirect()->route('mahasiswa.index')->with('swal', [
            'title' => 'Berhasil!',
            'text' => "{$updated} password mahasiswa berhasil direset ke 4 digit terakhir nomor HP.",
            'icon' => 'success',
        ]);
    }
}
