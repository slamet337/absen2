<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    public const MODE_OFFLINE = 'offline';
    public const MODE_ONLINE = 'online';

    protected $fillable = [
        'activity_id',
        'location_id',
        'code',
        'name',
        'gugus',
        'shift_group',
        'capacity',
        'type',
        'meeting_link',
        'schedule_date',
        'attendance_start_time',
        'attendance_end_time',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'schedule_date' => 'date',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function officers(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function qrTokens(): HasMany
    {
        return $this->hasMany(AttendanceQrToken::class);
    }

    /**
     * Tentukan kode kelompok A atau B (dari kolom shift_group, atau otomatis dari huruf terakhir kode ruangan).
     */
    public function resolvedShiftGroup(): ?string
    {
        if (in_array($this->shift_group, ['A', 'B'], true)) {
            return $this->shift_group;
        }

        $lastChar = strtoupper(substr(trim((string) $this->code), -1));

        return in_array($lastChar, ['A', 'B'], true) ? $lastChar : null;
    }

    /**
     * Hitung mode 'offline' atau 'online' untuk tanggal tertentu berdasarkan rotasi kode A / B:
     * - PSDKU Morowali & Tojo Una-Una pada kegiatan PKKMB: SELALU online
     * - Hari ganjil (Hari ke-1, 3, ...): A = offline, B = online
     * - Hari genap  (Hari ke-2, 4, ...): A = online,  B = offline
     */
    public function modeForDate(?Carbon $date = null, ?Activity $activity = null, ?Student $student = null): string
    {
        if ($student?->isPsdkuOnlineOnly($activity ?? $this->activity)) {
            return self::MODE_ONLINE;
        }

        $group = $this->resolvedShiftGroup();
        if (! $group) {
            return $this->type === self::MODE_ONLINE ? self::MODE_ONLINE : self::MODE_OFFLINE;
        }

        $targetDate = ($date ?? Carbon::now(config('app.timezone', 'Asia/Makassar')))->copy()->startOfDay();
        $act = $activity ?? $this->activity;
        $startDate = $act?->start_date?->copy()->startOfDay() ?? $targetDate->copy();

        // Hari ke-1 = 1, Hari ke-2 = 2, dst (jika sebelum start_date, pakai hari ke-1)
        $diffDays = (int) $startDate->diffInDays($targetDate, false);
        $dayNumber = $diffDays >= 0 ? $diffDays + 1 : 1;
        $isOddDay = ($dayNumber % 2) === 1;

        if ($group === 'A') {
            return $isOddDay ? self::MODE_OFFLINE : self::MODE_ONLINE;
        }

        return $isOddDay ? self::MODE_ONLINE : self::MODE_OFFLINE;
    }

    public function modeToday(?Activity $activity = null, ?Student $student = null): string
    {
        return $this->modeForDate(Carbon::now(config('app.timezone', 'Asia/Makassar')), $activity, $student);
    }

    /**
     * Jadwal rotasi mengikuti rentang tanggal kegiatan aktif (maks 4 hari).
     * Jika start_date == end_date (kegiatan 1 hari), hanya menampilkan Hari ke-1.
     *
     * @return list<array{day: int, date: Carbon, mode: string, is_today: bool}>
     */
    public function rotationSchedule(?Activity $activity = null, ?Student $student = null): array
    {
        $act = $activity ?? $this->activity;
        $today = Carbon::now(config('app.timezone', 'Asia/Makassar'))->startOfDay();
        $startDate = $act?->start_date?->copy()->startOfDay() ?? $today->copy();
        $endDate = $act?->end_date?->copy()->startOfDay();

        if ($endDate && $endDate->greaterThanOrEqualTo($startDate)) {
            $totalDays = min((int) $startDate->diffInDays($endDate) + 1, 4);
        } elseif ($act && (int) $act->max_sessions <= 1) {
            $totalDays = 1;
        } else {
            $totalDays = 2;
        }

        $schedule = [];
        for ($day = 1; $day <= $totalDays; $day++) {
            $date = $startDate->copy()->addDays($day - 1);
            $schedule[] = [
                'day' => $day,
                'date' => $date,
                'mode' => $this->modeForDate($date, $act, $student),
                'is_today' => $date->isSameDay($today),
            ];
        }

        return $schedule;
    }

    public function isFull(?int $excludeStudentId = null): bool
    {
        if ($this->capacity === null) {
            return false;
        }

        $count = $this->students()
            ->when($excludeStudentId, fn ($q) => $q->where('id', '!=', $excludeStudentId))
            ->count();

        return $count >= $this->capacity;
    }

    public function remainingCapacity(?int $excludeStudentId = null): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        $count = $this->students()
            ->when($excludeStudentId, fn ($q) => $q->where('id', '!=', $excludeStudentId))
            ->count();

        return max(0, $this->capacity - $count);
    }

    public function isAttendanceWindowOpen(?Carbon $now = null): bool
    {
        $now = $now ?? Carbon::now(config('app.timezone', 'Asia/Makassar'));

        if ($this->schedule_date && ! $this->schedule_date->isSameDay($now)) {
            return false;
        }

        if ($this->attendance_start_time && $this->attendance_end_time) {
            $currentTime = $now->format('H:i:s');

            return $currentTime >= $this->attendance_start_time && $currentTime <= $this->attendance_end_time;
        }

        return true;
    }
}
