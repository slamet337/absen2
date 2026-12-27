<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Faculty;
use App\Models\MasterStudent;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Services\StudentDataMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterStudentController extends Controller
{
    public function __construct(private readonly StudentDataMatcher $matcher) {}

    public function index(Request $request): View
    {
        $activities = Activity::orderByDesc('is_active')->orderByDesc('id')->get();
        $selectedActivity = $request->filled('activity_id')
            ? $activities->firstWhere('id', $request->integer('activity_id'))
            : ($activities->firstWhere('is_active', true) ?? $activities->first());

        $masters = MasterStudent::with(['activity', 'faculty', 'studyProgram', 'room.location', 'student.room.location'])
            ->when($selectedActivity, fn ($q) => $q->where('activity_id', $selectedActivity->id))
            ->orderBy('nim')
            ->get();

        return view('admin.master_students.index', [
            'title' => 'Data Master Mahasiswa',
            'activities' => $activities,
            'selectedActivity' => $selectedActivity,
            'masters' => $masters,
            'faculties' => Faculty::orderBy('code')->get(),
            'prodi' => StudyProgram::with('faculty')->orderBy('name')->get(),
            'rooms' => Room::with('location')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $activityId = $request->integer('activity_id')
            ?: Activity::active()->latest('id')->value('id')
            ?: Activity::latest('id')->value('id');

        $validated = $request->validate([
            'activity_id' => ['nullable', 'exists:activities,id'],
            'nim' => [
                'required',
                'string',
                'max:20',
                Rule::unique('master_students', 'nim')->where(fn ($q) => $q->where('activity_id', $activityId)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'exists:study_programs,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'scheduled_date' => ['nullable', 'date'],
        ]);

        $validated['activity_id'] = $activityId;
        $validated['nim'] = $this->matcher->normalizeNim($validated['nim']);
        $validated['name'] = trim($validated['name']);
        $validated['phone'] = trim($validated['phone']);

        MasterStudent::create($validated);

        // Cocokkan ulang otomatis bila sudah ada akun mahasiswa dengan NIM ini
        if ($student = Student::where('nim', $validated['nim'])->first()) {
            $this->matcher->verifyAndSyncStudent($student, $activityId);
        }

        return redirect()->route('master-students.index', $activityId ? ['activity_id' => $activityId] : [])->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Data master mahasiswa berhasil ditambahkan.',
            'icon' => 'success',
        ]);
    }

    public function update(Request $request, MasterStudent $masterStudent): RedirectResponse
    {
        $activityId = $request->integer('activity_id') ?: $masterStudent->activity_id;

        $validated = $request->validate([
            'activity_id' => ['nullable', 'exists:activities,id'],
            'nim' => [
                'required',
                'string',
                'max:20',
                Rule::unique('master_students', 'nim')
                    ->where(fn ($q) => $q->where('activity_id', $activityId))
                    ->ignore($masterStudent->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'exists:study_programs,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'scheduled_date' => ['nullable', 'date'],
        ]);

        $validated['activity_id'] = $activityId;
        $validated['nim'] = $this->matcher->normalizeNim($validated['nim']);
        $validated['name'] = trim($validated['name']);
        $validated['phone'] = trim($validated['phone']);

        $masterStudent->update($validated);

        if ($student = Student::where('nim', $validated['nim'])->first()) {
            $this->matcher->verifyAndSyncStudent($student, $activityId);
        }

        return redirect()->route('master-students.index', $activityId ? ['activity_id' => $activityId] : [])->with('swal', [
            'title' => 'Berhasil!',
            'text' => 'Data master mahasiswa berhasil diperbarui.',
            'icon' => 'success',
        ]);
    }

    public function destroy(MasterStudent $masterStudent): RedirectResponse
    {
        $nim = $masterStudent->nim;
        $activityId = $masterStudent->activity_id;
        $masterStudent->delete();

        if ($student = Student::where('nim', $nim)->first()) {
            $this->matcher->verifyAndSyncStudent($student, $activityId);
        }

        return redirect()->route('master-students.index', $activityId ? ['activity_id' => $activityId] : [])->with('swal', [
            'title' => 'Terhapus!',
            'text' => 'Data master mahasiswa berhasil dihapus.',
            'icon' => 'success',
        ]);
    }

    /**
     * Hapus keseluruhan data master mahasiswa pada kegiatan terpilih (atau semua bila tanpa activity_id)
     * dan reset status verifikasi akun mahasiswa.
     */
    public function destroyAll(Request $request): RedirectResponse
    {
        $activityId = $request->integer('activity_id') ?: null;
        $deletedCount = 0;

        DB::transaction(function () use ($activityId, &$deletedCount) {
            $query = MasterStudent::query()->when($activityId, fn ($q) => $q->where('activity_id', $activityId));
            $deletedCount = $query->count();
            $query->delete();

            if (! $activityId || (int) $activityId === (int) Activity::active()->latest('id')->value('id')) {
                Student::query()->update([
                    'is_verified' => false,
                    'verification_status' => Student::VERIFICATION_NOT_FOUND,
                    'verification_notes' => 'NIM tidak ditemukan pada data master resmi kegiatan ini.',
                    'verified_at' => null,
                ]);
            }
        });

        return redirect()->route('master-students.index', $activityId ? ['activity_id' => $activityId] : [])->with('swal', [
            'title' => 'Semua Data Dihapus!',
            'text' => "{$deletedCount} data master mahasiswa berhasil dihapus dan status verifikasi akun mahasiswa direset.",
            'icon' => 'success',
        ]);
    }

    public function rematchAll(Request $request): RedirectResponse
    {
        $activityId = $request->integer('activity_id') ?: Activity::active()->latest('id')->value('id');
        $matched = 0;
        $unmatched = 0;

        Student::with('user')->chunkById(100, function ($students) use ($activityId, &$matched, &$unmatched) {
            foreach ($students as $student) {
                $res = $this->matcher->verifyAndSyncStudent($student, $activityId);
                if ($res['matched']) {
                    $matched++;
                } else {
                    $unmatched++;
                }
            }
        });

        return redirect()->route('master-students.index', $activityId ? ['activity_id' => $activityId] : [])->with('swal', [
            'title' => 'Pencocokan Selesai!',
            'text' => "Cocok/Terverifikasi & ruangan tersinkron ke akun mahasiswa: {$matched}. Belum cocok: {$unmatched}.",
            'icon' => 'info',
        ]);
    }

    /**
     * Download template CSV untuk Import Data Master Mahasiswa.
     */
    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['nim', 'nama', 'no_hp', 'fakultas', 'prodi', 'ruangan', 'tanggal_sesi']);
            fputcsv($handle, ['F5512510011', 'CONTOH MAHASISWA SATU', '081234567891', 'F', 'Teknik Informatika', 'G1Z1A', now()->toDateString()]);
            fputcsv($handle, ['A1112510012', 'CONTOH MAHASISWA DUA', '085298765432', 'A', 'Pendidikan Bahasa Inggris', '', now()->toDateString()]);

            fclose($handle);
        }, 'template-data-master-mahasiswa.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Import massal Data Master Mahasiswa dari file CSV/TXT (koma, titik koma, atau tab)
     * dan langsung mencocokkan ulang akun mahasiswa yang sudah terdaftar.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'activity_id' => ['nullable', 'exists:activities,id'],
            'file' => ['required', 'file', 'max:10240'],
        ], [
            'file.required' => 'Pilih file CSV untuk diimpor.',
            'file.max' => 'Ukuran file maksimal 10MB.',
        ]);

        $targetActivityId = $request->integer('activity_id')
            ?: Activity::active()->latest('id')->value('id')
            ?: Activity::latest('id')->value('id');
        $redirectParams = $targetActivityId ? ['activity_id' => $targetActivityId] : [];

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'xlsx' || $ext === 'xls') {
            if ($ext === 'xlsx' && class_exists(\ZipArchive::class)) {
                $rows = $this->parseXlsx($file->getRealPath());
            } else {
                return redirect()->route('master-students.index')->with('swal', [
                    'title' => 'Simpan Sebagai CSV',
                    'text' => 'Ekstensi PHP Zip belum aktif di server untuk membaca file .xlsx/.xls langsung. Silakan buka di Excel lalu pilih Save As -> CSV UTF-8 (*.csv), kemudian import kembali.',
                    'icon' => 'warning',
                ]);
            }
        } elseif (in_array($ext, ['csv', 'txt'], true)) {
            $rows = $this->parseCsv($file->getRealPath());
        } else {
            return redirect()->route('master-students.index')->with('swal', [
                'title' => 'Format Tidak Didukung',
                'text' => 'Gunakan file berformat .csv atau .txt (atau .xlsx jika ekstensi Zip aktif).',
                'icon' => 'error',
            ]);
        }

        if (empty($rows)) {
            return redirect()->route('master-students.index')->with('swal', [
                'title' => 'File Kosong / Format Tidak Sesuai',
                'text' => 'Tidak ada baris data yang dapat dibaca. Pastikan baris pertama berisi header kolom (nim, nama, no_hp, ...).',
                'icon' => 'error',
            ]);
        }

        $faculties = Faculty::pluck('id', 'code')->mapWithKeys(fn ($id, $code) => [strtoupper($code) => $id])->toArray();
        $facultyNames = Faculty::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower($name, 'UTF-8') => $id])->toArray();
        $rooms = Room::pluck('id', 'code')->mapWithKeys(fn ($id, $code) => [strtoupper($code) => $id])->toArray();
        $prodis = [];
        foreach (StudyProgram::all() as $sp) {
            $prodis[$sp->faculty_id . '|' . mb_strtolower($sp->name, 'UTF-8')] = $sp->id;
            $prodis['|' . mb_strtolower($sp->name, 'UTF-8')] = $sp->id;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $syncedMatched = 0;

        DB::transaction(function () use (
            $rows,
            $targetActivityId,
            &$faculties,
            &$facultyNames,
            &$rooms,
            &$prodis,
            &$created,
            &$updated,
            &$skipped,
            &$syncedMatched
        ) {
            foreach ($rows as $row) {
                $nim = $this->matcher->normalizeNim($row['nim'] ?? '');
                $name = trim((string) ($row['name'] ?? ''));
                $phone = trim((string) ($row['phone'] ?? ''));

                if ($nim === '' || $name === '') {
                    $skipped++;
                    continue;
                }

                // Resolve faculty
                $facultyId = null;
                $facRaw = trim((string) ($row['faculty'] ?? ''));
                if ($facRaw !== '') {
                    $facKeyUpper = strtoupper($facRaw);
                    $facKeyLower = mb_strtolower($facRaw, 'UTF-8');
                    if (isset($faculties[$facKeyUpper])) {
                        $facultyId = $faculties[$facKeyUpper];
                    } elseif (isset($facultyNames[$facKeyLower])) {
                        $facultyId = $facultyNames[$facKeyLower];
                    } else {
                        // Format "F - Fakultas Teknik"
                        if (preg_match('/^([A-Z]{1,5})\s*[-:]/i', $facRaw, $m) && isset($faculties[strtoupper($m[1])])) {
                            $facultyId = $faculties[strtoupper($m[1])];
                        } else {
                            $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $facRaw), 0, 10)) ?: 'FAK';
                            $newFac = Faculty::firstOrCreate(['code' => $code], ['name' => $facRaw]);
                            $faculties[$code] = $newFac->id;
                            $facultyNames[$facKeyLower] = $newFac->id;
                            $facultyId = $newFac->id;
                        }
                    }
                }

                // Resolve study program
                $prodiId = null;
                $prodiRaw = trim((string) ($row['prodi'] ?? ''));
                if ($prodiRaw !== '') {
                    $prodiLower = mb_strtolower($prodiRaw, 'UTF-8');
                    if ($facultyId && isset($prodis[$facultyId . '|' . $prodiLower])) {
                        $prodiId = $prodis[$facultyId . '|' . $prodiLower];
                    } elseif (isset($prodis['|' . $prodiLower])) {
                        $prodiId = $prodis['|' . $prodiLower];
                    } elseif ($facultyId) {
                        $sp = StudyProgram::firstOrCreate([
                            'faculty_id' => $facultyId,
                            'name' => $prodiRaw,
                        ]);
                        $prodis[$facultyId . '|' . $prodiLower] = $sp->id;
                        $prodis['|' . $prodiLower] = $sp->id;
                        $prodiId = $sp->id;
                    }
                }

                // Resolve room (optional — jika kosong, StudentDataMatcher otomatis memakai akhiran NIM & kuota)
                $roomId = null;
                $roomRaw = strtoupper(trim((string) ($row['room'] ?? '')));
                if ($roomRaw !== '' && isset($rooms[$roomRaw])) {
                    $roomId = $rooms[$roomRaw];
                }

                // Resolve date
                $scheduledDate = null;
                $dateRaw = trim((string) ($row['date'] ?? ''));
                if ($dateRaw !== '' && $dateRaw !== '0000-00-00') {
                    try {
                        $scheduledDate = \Carbon\Carbon::parse($dateRaw)->toDateString();
                    } catch (\Throwable) {
                        $scheduledDate = null;
                    }
                }

                $payload = [
                    'name' => $name,
                    'phone' => $phone !== '' ? $phone : null,
                ];
                if ($facultyId !== null) {
                    $payload['faculty_id'] = $facultyId;
                }
                if ($prodiId !== null) {
                    $payload['study_program_id'] = $prodiId;
                }
                if ($roomId !== null) {
                    $payload['room_id'] = $roomId;
                }
                if ($scheduledDate !== null) {
                    $payload['scheduled_date'] = $scheduledDate;
                }

                $existing = MasterStudent::where('activity_id', $targetActivityId)
                    ->where('nim', $nim)
                    ->first();
                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    MasterStudent::create(array_merge([
                        'activity_id' => $targetActivityId,
                        'nim' => $nim,
                    ], $payload));
                    $created++;
                }

                // Langsung cocokkan & sinkronkan ruangan ke akun mahasiswa bila sudah terdaftar
                if ($student = Student::with('user')->where('nim', $nim)->first()) {
                    $res = $this->matcher->verifyAndSyncStudent($student, $targetActivityId);
                    if ($res['matched']) {
                        $syncedMatched++;
                    }
                }
            }
        });

        return redirect()->route('master-students.index', $redirectParams)->with('swal', [
            'title' => 'Import Data Master Selesai!',
            'text' => "Baru: {$created}, Diperbarui: {$updated}, Dilewati: {$skipped}. Akun mahasiswa langsung cocok & ruangan tersinkron: {$syncedMatched}.",
            'icon' => 'success',
        ]);
    }

    /**
     * Parse file CSV/TXT dengan deteksi otomatis delimiter (koma, titik koma, atau tab) dan mapping header fleksibel.
     *
     * @return list<array<string, string>>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        // Buang UTF-8 BOM jika ada
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);

        // Deteksi delimiter paling dominan pada baris header
        $candidates = [',', ';', "\t"];
        $delimiter = ',';
        $maxCount = -1;
        foreach ($candidates as $cand) {
            $cnt = substr_count($firstLine, $cand);
            if ($cnt > $maxCount) {
                $maxCount = $cnt;
                $delimiter = $cand;
            }
        }

        $rawHeaders = str_getcsv($firstLine, $delimiter);
        $headerMap = $this->mapHeaders($rawHeaders);

        if (! isset($headerMap['nim']) || ! isset($headerMap['name'])) {
            fclose($handle);

            return [];
        }

        $rows = [];
        while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = [
                'nim' => (string) ($line[$headerMap['nim']] ?? ''),
                'name' => (string) ($line[$headerMap['name']] ?? ''),
                'phone' => isset($headerMap['phone']) ? (string) ($line[$headerMap['phone']] ?? '') : '',
                'faculty' => isset($headerMap['faculty']) ? (string) ($line[$headerMap['faculty']] ?? '') : '',
                'prodi' => isset($headerMap['prodi']) ? (string) ($line[$headerMap['prodi']] ?? '') : '',
                'room' => isset($headerMap['room']) ? (string) ($line[$headerMap['room']] ?? '') : '',
                'date' => isset($headerMap['date']) ? (string) ($line[$headerMap['date']] ?? '') : '',
            ];
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Parse file XLSX sederhana menggunakan ZipArchive + SimpleXML (bila ekstensi Zip aktif).
     *
     * @return list<array<string, string>>
     */
    private function parseXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        if (($ssXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($ssXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            return [];
        }

        $sheet = simplexml_load_string($sheetXml);
        if (! $sheet || ! isset($sheet->sheetData->row)) {
            return [];
        }

        $matrix = [];
        foreach ($sheet->sheetData->row as $row) {
            $line = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $colLetters = preg_replace('/\d+/', '', $ref);
                $colIdx = 0;
                for ($i = 0; $i < strlen($colLetters); $i++) {
                    $colIdx = $colIdx * 26 + (ord(strtoupper($colLetters[$i])) - 64);
                }
                $colIdx--;

                $type = (string) $cell['t'];
                $val = (string) ($cell->v ?? '');
                if ($type === 's') {
                    $val = $sharedStrings[(int) $val] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                }
                $line[$colIdx] = $val;
            }
            if (! empty($line)) {
                ksort($line);
                $matrix[] = $line;
            }
        }

        if (count($matrix) < 2) {
            return [];
        }

        $rawHeaders = array_shift($matrix);
        $maxCol = max(array_keys($rawHeaders));
        $normalizedList = [];
        for ($i = 0; $i <= $maxCol; $i++) {
            $normalizedList[$i] = $rawHeaders[$i] ?? '';
        }
        $headerMap = $this->mapHeaders($normalizedList);

        if (! isset($headerMap['nim']) || ! isset($headerMap['name'])) {
            return [];
        }

        $rows = [];
        foreach ($matrix as $line) {
            $rows[] = [
                'nim' => (string) ($line[$headerMap['nim']] ?? ''),
                'name' => (string) ($line[$headerMap['name']] ?? ''),
                'phone' => isset($headerMap['phone']) ? (string) ($line[$headerMap['phone']] ?? '') : '',
                'faculty' => isset($headerMap['faculty']) ? (string) ($line[$headerMap['faculty']] ?? '') : '',
                'prodi' => isset($headerMap['prodi']) ? (string) ($line[$headerMap['prodi']] ?? '') : '',
                'room' => isset($headerMap['room']) ? (string) ($line[$headerMap['room']] ?? '') : '',
                'date' => isset($headerMap['date']) ? (string) ($line[$headerMap['date']] ?? '') : '',
            ];
        }

        return $rows;
    }

    /**
     * Map nama kolom fleksibel (Indonesia/Inggris) ke kunci internal.
     *
     * @param  array<int, string|null>  $rawHeaders
     * @return array<string, int>
     */
    private function mapHeaders(array $rawHeaders): array
    {
        $aliases = [
            'nim' => ['nim', 'stambuk', 'nostambuk', 'npm', 'nisn'],
            'name' => ['nama', 'name', 'namaresmi', 'namalengkap', 'namamahasiswa'],
            'phone' => ['nohp', 'nomorhp', 'nomorhp_resmi', 'nomorhpresmi', 'hp', 'telepon', 'telp', 'wa', 'whatsapp', 'phone', 'notelp'],
            'faculty' => ['fakultas', 'kodefakultas', 'faculty', 'fak'],
            'prodi' => ['prodi', 'programstudi', 'jurusan', 'studyprogram'],
            'room' => ['ruangan', 'ruang', 'koderuangan', 'ruanganmaster', 'ruanganpenempatan', 'kelas', 'kodekelas', 'room'],
            'date' => ['tanggal', 'tgl', 'tanggalsesi', 'scheduleddate', 'date'],
        ];

        $map = [];
        foreach ($rawHeaders as $idx => $header) {
            $clean = preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $header), 'UTF-8'));
            foreach ($aliases as $key => $list) {
                if (! isset($map[$key]) && in_array($clean, $list, true)) {
                    $map[$key] = $idx;
                    break;
                }
            }
        }

        return $map;
    }
}
