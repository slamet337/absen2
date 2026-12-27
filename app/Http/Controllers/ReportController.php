<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Faculty;
use App\Models\Location;
use App\Models\MasterStudent;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('reports.index', array_merge($data, [
            'title' => 'Laporan & Rekap Absensi',
        ]));
    }

    public function print(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('reports.print', array_merge($data, [
            'title' => 'Cetak Laporan Absensi',
        ]));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $data = $this->buildReportData($request);
        $activity = $data['selectedActivity'];
        $maxSessions = $data['maxSessions'];
        $rows = $data['studentRows'];

        $slug = $activity ? preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($activity->slug ?: $activity->name)) : 'absensi';
        $fileName = 'laporan-absensi-' . trim($slug, '-') . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows, $maxSessions, $data) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Microsoft Excel membaca karakter Indonesia dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            $headers = [
                'No',
                'NIM',
                'Nama Mahasiswa',
                'Fakultas',
                'Program Studi',
                'Kode Ruangan',
                'Lokasi / Gugus',
                'Kelompok / Mode',
            ];

            for ($s = 1; $s <= $maxSessions; $s++) {
                $sessName = $data['sessionLabels'][$s] ?? "Sesi {$s}";
                $headers[] = "Sesi {$s} ({$sessName})";
            }

            $headers[] = 'Total Hadir';
            $headers[] = 'Total Izin';
            $headers[] = 'Total Sakit';
            $headers[] = 'Total Sesi';
            $headers[] = 'Persentase Hadir (%)';
            $headers[] = 'Status Akhir';

            fputcsv($out, $headers);

            foreach ($rows as $idx => $row) {
                $student = $row['student'];
                $line = [
                    $idx + 1,
                    $student->nim,
                    $student->name,
                    $student->faculty?->name ?? '-',
                    $student->studyProgram?->name ?? '-',
                    $student->room?->code ?? '-',
                    $student->room?->location?->name ?? $student->room?->gugus ?? '-',
                    $row['group_label'],
                ];

                for ($s = 1; $s <= $maxSessions; $s++) {
                    $att = $row['sessions'][$s] ?? null;
                    if (! $att) {
                        $line[] = 'BELUM ABSEN';
                    } else {
                        $time = $att->registered_at ? $att->registered_at->format('d/m H:i') : '';
                        $line[] = trim(strtoupper($att->status) . ($time ? " ({$time})" : ''));
                    }
                }

                $line[] = $row['hadir_count'];
                $line[] = $row['izin_count'];
                $line[] = $row['sakit_count'];
                $line[] = $maxSessions;
                $line[] = $row['attendance_percent'];
                $line[] = $row['final_status_label'];

                fputcsv($out, $line);
            }

            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Kumpulkan seluruh data rekap absensi dengan filter & pembatasan ruangan Petugas.
     *
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $user = $request->user();
        $isPetugas = $user->isPetugas();

        $activities = Activity::orderByDesc('is_active')->orderByDesc('id')->get();
        $selectedActivityId = $request->integer('activity_id') ?: null;
        $selectedActivity = $selectedActivityId
            ? $activities->firstWhere('id', $selectedActivityId)
            : ($activities->firstWhere('is_active', true) ?? $activities->first());

        $maxSessions = $selectedActivity
            ? max(1, min((int) $selectedActivity->max_sessions, AttendanceSession::MAX_SESSIONS_LIMIT))
            : AttendanceSession::MAX_SESSIONS_LIMIT;

        $sessions = $selectedActivity
            ? AttendanceSession::where('activity_id', $selectedActivity->id)
                ->where('session_number', '<=', $maxSessions)
                ->orderBy('session_number')
                ->get()
            : collect();

        $sessionMap = $sessions->keyBy('session_number');
        $sessionLabels = [];
        for ($s = 1; $s <= $maxSessions; $s++) {
            $sessionLabels[$s] = $sessionMap->get($s)?->name ?? "Sesi {$s}";
        }

        // Daftar pilihan filter
        $locations = $isPetugas ? collect() : Location::orderBy('code')->get();
        $rooms = Room::with('location')
            ->when($isPetugas, fn ($q) => $q->where('id', $user->room_id ?? 0))
            ->orderBy('code')
            ->get();
        $faculties = $isPetugas ? collect() : Faculty::orderBy('name')->get();
        $studyPrograms = $isPetugas ? collect() : StudyProgram::orderBy('name')->get();

        // Nilai filter aktif
        $filterLocationId = $isPetugas ? null : ($request->integer('location_id') ?: null);
        $filterRoomId = $isPetugas ? ($user->room_id ?: 0) : ($request->integer('room_id') ?: null);
        $filterFacultyId = $isPetugas ? null : ($request->integer('faculty_id') ?: null);
        $filterStudyProgramId = $isPetugas ? null : ($request->integer('study_program_id') ?: null);
        $filterStatus = (string) $request->query('status', 'semua');
        $filterDate = trim((string) $request->query('date', ''));
        $searchQuery = trim((string) $request->query('q', ''));

        // Query mahasiswa sesuai data master kegiatan terpilih, scope ruangan & filter
        $studentsQuery = Student::with(['faculty', 'studyProgram', 'room.location'])
            ->orderBy('nim');

        if ($selectedActivity) {
            $registeredNims = MasterStudent::where('activity_id', $selectedActivity->id)
                ->pluck('nim');
            $studentsQuery->whereIn('nim', $registeredNims);
        }

        if ($isPetugas) {
            $studentsQuery->where('room_id', $user->room_id ?? 0);
        } elseif ($filterRoomId) {
            $studentsQuery->where('room_id', $filterRoomId);
        }

        if ($filterLocationId) {
            $studentsQuery->whereHas('room', fn ($q) => $q->where('location_id', $filterLocationId));
        }

        if ($filterFacultyId) {
            $studentsQuery->where('faculty_id', $filterFacultyId);
        }

        if ($filterStudyProgramId) {
            $studentsQuery->where('study_program_id', $filterStudyProgramId);
        }

        if ($searchQuery !== '') {
            $studentsQuery->where(function ($q) use ($searchQuery) {
                $q->where('nim', 'like', "%{$searchQuery}%")
                    ->orWhere('name', 'like', "%{$searchQuery}%");
            });
        }

        /** @var Collection<int, Student> $students */
        $students = $studentsQuery->get();
        $studentIds = $students->pluck('id');

        // Ambil seluruh catatan absensi sekali (tanpa N+1)
        $attendances = collect();
        if ($selectedActivity && $studentIds->isNotEmpty()) {
            $attQuery = Attendance::where('activity_id', $selectedActivity->id)
                ->whereIn('student_id', $studentIds)
                ->where('session_number', '<=', $maxSessions)
                ->orderByDesc('registered_at');

            if ($filterDate !== '') {
                $attQuery->whereDate('attendance_date', $filterDate);
            }

            $attendances = $attQuery->get();
        }

        // Kelompokkan absensi per mahasiswa -> per nomor sesi (ambil catatan terbaru jika ada duplikasi tanggal berbeda)
        $attendancesByStudent = [];
        foreach ($attendances as $att) {
            $sid = $att->student_id;
            $sn = (int) $att->session_number;
            if (! isset($attendancesByStudent[$sid][$sn])) {
                $attendancesByStudent[$sid][$sn] = $att;
            }
        }

        $allStudentRows = collect();
        foreach ($students as $student) {
            $studentSessions = [];
            $hadirCount = 0;
            $izinCount = 0;
            $sakitCount = 0;
            $alphaCount = 0;
            $recordedCount = 0;

            for ($s = 1; $s <= $maxSessions; $s++) {
                $att = $attendancesByStudent[$student->id][$s] ?? null;
                $studentSessions[$s] = $att;

                if ($att) {
                    $recordedCount++;
                    match ($att->status) {
                        Attendance::STATUS_HADIR => $hadirCount++,
                        Attendance::STATUS_IZIN => $izinCount++,
                        Attendance::STATUS_SAKIT => $sakitCount++,
                        Attendance::STATUS_ALPHA => $alphaCount++,
                        default => null,
                    };
                }
            }

            $isComplete = $hadirCount >= $maxSessions;
            $percentage = $maxSessions > 0 ? round(($hadirCount / $maxSessions) * 100, 1) : 0.0;

            if ($isComplete) {
                $finalStatus = 'lengkap';
                $finalStatusLabel = 'Lengkap (Berhak Sertifikat)';
                $finalStatusBadge = 'success';
            } elseif ($recordedCount === 0) {
                $finalStatus = 'belum_absen';
                $finalStatusLabel = 'Belum Absen';
                $finalStatusBadge = 'secondary';
            } else {
                $finalStatus = 'belum_lengkap';
                $finalStatusLabel = "Belum Lengkap ({$hadirCount}/{$maxSessions})";
                $finalStatusBadge = 'warning';
            }

            if ($student->isPsdkuOnlineOnly($selectedActivity)) {
                $groupLabel = 'PSDKU (Online)';
            } elseif ($group = $student->room?->resolvedShiftGroup()) {
                $groupLabel = "Kode {$group}";
            } else {
                $groupLabel = strtoupper($student->room?->type ?? '-');
            }

            $allStudentRows->push([
                'student' => $student,
                'sessions' => $studentSessions,
                'hadir_count' => $hadirCount,
                'izin_count' => $izinCount,
                'sakit_count' => $sakitCount,
                'alpha_count' => $alphaCount,
                'recorded_count' => $recordedCount,
                'is_complete' => $isComplete,
                'attendance_percent' => $percentage,
                'final_status' => $finalStatus,
                'final_status_label' => $finalStatusLabel,
                'final_status_badge' => $finalStatusBadge,
                'group_label' => $groupLabel,
            ]);
        }

        // Terapkan filter status pada baris yang ditampilkan
        $studentRows = match ($filterStatus) {
            'lengkap' => $allStudentRows->where('is_complete', true)->values(),
            'belum_lengkap' => $allStudentRows->where('final_status', 'belum_lengkap')->values(),
            'belum_absen' => $allStudentRows->where('final_status', 'belum_absen')->values(),
            'hadir' => $allStudentRows->filter(fn ($r) => $r['hadir_count'] > 0)->values(),
            'izin' => $allStudentRows->filter(fn ($r) => $r['izin_count'] > 0)->values(),
            'sakit' => $allStudentRows->filter(fn ($r) => $r['sakit_count'] > 0)->values(),
            'alpha' => $allStudentRows->filter(fn ($r) => $r['alpha_count'] > 0)->values(),
            default => $allStudentRows->values(),
        };

        // Statistik KPI (berdasarkan himpunan mahasiswa terfilter ruangan/lokasi/prodi/pencarian)
        $totalStudents = $studentRows->count();
        $completeCount = $studentRows->where('is_complete', true)->count();
        $izinTotal = $studentRows->sum('izin_count');
        $sakitTotal = $studentRows->sum('sakit_count');
        $notCompleteCount = $studentRows->where('is_complete', false)->count();
        $averagePercent = $totalStudents > 0
            ? round($studentRows->avg('attendance_percent'), 1)
            : 0.0;

        // Rekap per Sesi
        $sessionSummaries = [];
        for ($s = 1; $s <= $maxSessions; $s++) {
            $hadir = 0;
            $izin = 0;
            $sakit = 0;
            $alpha = 0;
            $belum = 0;

            foreach ($studentRows as $row) {
                $att = $row['sessions'][$s] ?? null;
                if (! $att) {
                    $belum++;
                } else {
                    match ($att->status) {
                        Attendance::STATUS_HADIR => $hadir++,
                        Attendance::STATUS_IZIN => $izin++,
                        Attendance::STATUS_SAKIT => $sakit++,
                        Attendance::STATUS_ALPHA => $alpha++,
                        default => $belum++,
                    };
                }
            }

            $sessObj = $sessionMap->get($s);
            $sessionSummaries[] = [
                'number' => $s,
                'name' => $sessObj?->name ?? "Sesi {$s}",
                'date' => $sessObj?->session_date,
                'is_open' => $sessObj?->is_open ?? false,
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpha' => $alpha,
                'belum' => $belum,
                'percent' => $totalStudents > 0 ? round(($hadir / $totalStudents) * 100, 1) : 0.0,
            ];
        }

        // Rekap per Ruangan / Gugus
        $roomSummaries = $studentRows
            ->groupBy(fn ($r) => $r['student']->room_id ?: 0)
            ->map(function (Collection $group, $roomId) {
                $room = $group->first()['student']->room;
                $count = $group->count();
                $complete = $group->where('is_complete', true)->count();
                $avg = $count > 0 ? round($group->avg('attendance_percent'), 1) : 0.0;

                return [
                    'room_id' => (int) $roomId,
                    'room_code' => $room?->code ?? 'Tanpa Ruangan',
                    'room_name' => $room?->name ?? '-',
                    'location_name' => $room?->location?->name ?? $room?->gugus ?? '-',
                    'group' => $room?->resolvedShiftGroup(),
                    'capacity' => $room?->capacity,
                    'student_count' => $count,
                    'complete_count' => $complete,
                    'not_complete_count' => $count - $complete,
                    'average_percent' => $avg,
                ];
            })
            ->sortBy('room_code')
            ->values();

        return [
            'activities' => $activities,
            'selectedActivity' => $selectedActivity,
            'maxSessions' => $maxSessions,
            'sessionLabels' => $sessionLabels,
            'locations' => $locations,
            'rooms' => $rooms,
            'faculties' => $faculties,
            'studyPrograms' => $studyPrograms,
            'filters' => [
                'activity_id' => $selectedActivity?->id,
                'location_id' => $filterLocationId,
                'room_id' => $isPetugas ? ($user->room_id ?? 0) : $filterRoomId,
                'faculty_id' => $filterFacultyId,
                'study_program_id' => $filterStudyProgramId,
                'status' => $filterStatus,
                'date' => $filterDate,
                'q' => $searchQuery,
            ],
            'kpi' => [
                'total_students' => $totalStudents,
                'complete_count' => $completeCount,
                'izin_sakit_count' => $izinTotal + $sakitTotal,
                'izin_count' => $izinTotal,
                'sakit_count' => $sakitTotal,
                'not_complete_count' => $notCompleteCount,
                'average_percent' => $averagePercent,
            ],
            'studentRows' => $studentRows,
            'sessionSummaries' => $sessionSummaries,
            'roomSummaries' => $roomSummaries,
            'isPetugas' => $isPetugas,
            'filterSummary' => $this->buildFilterSummary($isPetugas, $user->room, $locations, $rooms, $faculties, $studyPrograms, $filterLocationId, $filterRoomId, $filterFacultyId, $filterStudyProgramId, $filterStatus, $filterDate, $searchQuery),
        ];
    }

    /**
     * @return list<string>
     */
    private function buildFilterSummary(
        bool $isPetugas,
        ?Room $petugasRoom,
        Collection $locations,
        Collection $rooms,
        Collection $faculties,
        Collection $studyPrograms,
        ?int $locationId,
        ?int $roomId,
        ?int $facultyId,
        ?int $studyProgramId,
        string $status,
        string $date,
        string $searchQuery
    ): array {
        $items = [];

        if ($isPetugas) {
            $items[] = 'Ruangan Petugas: ' . ($petugasRoom?->code ?? '-');
        } else {
            if ($locationId) {
                $loc = $locations->firstWhere('id', $locationId);
                if ($loc) {
                    $items[] = "Lokasi: {$loc->name}";
                }
            }
            if ($roomId) {
                $rm = $rooms->firstWhere('id', $roomId);
                if ($rm) {
                    $items[] = "Ruangan: {$rm->code}";
                }
            }
            if ($facultyId) {
                $fac = $faculties->firstWhere('id', $facultyId);
                if ($fac) {
                    $items[] = "Fakultas: {$fac->name}";
                }
            }
            if ($studyProgramId) {
                $prodi = $studyPrograms->firstWhere('id', $studyProgramId);
                if ($prodi) {
                    $items[] = "Prodi: {$prodi->name}";
                }
            }
        }

        if ($status !== '' && $status !== 'semua') {
            $items[] = 'Status: ' . strtoupper(str_replace('_', ' ', $status));
        }
        if ($date !== '') {
            $items[] = "Tanggal: {$date}";
        }
        if ($searchQuery !== '') {
            $items[] = "Pencarian: {$searchQuery}";
        }

        return $items;
    }
}
