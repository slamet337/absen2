<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    public const VERIFICATION_MATCHED = 'matched';
    public const VERIFICATION_MISMATCH = 'mismatch';
    public const VERIFICATION_NOT_FOUND = 'not_found';

    protected $fillable = [
        'user_id',
        'nim',
        'name',
        'faculty_id',
        'study_program_id',
        'room_id',
        'phone',
        'photo_path',
        'statement_pdf_path',
        'scheduled_date',
        'is_verified',
        'verification_status',
        'verification_notes',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceRequests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function canPrintIdCard(): bool
    {
        return (bool) $this->is_verified;
    }

    /**
     * Cek apakah mahasiswa terdaftar pada data master kegiatan tertentu.
     */
    public function isRegisteredForActivity(?Activity $activity): bool
    {
        if (! $activity) {
            return false;
        }

        return MasterStudent::where('activity_id', $activity->id)
            ->where('nim', strtoupper(trim((string) $this->nim)))
            ->exists();
    }

    /**
     * Cek apakah mahasiswa berasal dari prodi/fakultas PSDKU Morowali atau PSDKU Tojo Una-Una.
     */
    public function isPsdkuStudent(): bool
    {
        $facCode = strtoupper((string) $this->faculty?->code);
        if (in_array($facCode, ['ZM', 'ZT'], true)) {
            return true;
        }

        $nimUpper = strtoupper(trim((string) $this->nim));
        if (str_starts_with($nimUpper, 'ZM') || str_starts_with($nimUpper, 'ZT')) {
            return true;
        }

        $combined = mb_strtolower(
            trim(($this->faculty?->name ?? '') . ' ' . ($this->studyProgram?->name ?? '')),
            'UTF-8'
        );

        return str_contains($combined, 'psdku')
            || str_contains($combined, 'morowali')
            || str_contains($combined, 'tojo una');
    }

    /**
     * Pada kegiatan PKKMB, mahasiswa PSDKU Tojo Una-Una & Morowali wajib ONLINE (tidak ada offline).
     */
    public function isPsdkuOnlineOnly(?Activity $activity = null): bool
    {
        if (! $this->isPsdkuStudent()) {
            return false;
        }

        $act = $activity ?? Activity::active()->latest('id')->first();
        if (! $act) {
            return true;
        }

        return $act->isPkkmb();
    }

    public function effectiveScheduleDate(): ?Carbon
    {
        return $this->scheduled_date ?? $this->room?->schedule_date;
    }

    public function canSelfRegister(?Carbon $now = null): bool
    {
        $now = $now ?? Carbon::now(config('app.timezone', 'Asia/Makassar'));
        $scheduleDate = $this->effectiveScheduleDate();

        if ($scheduleDate && ! $scheduleDate->isSameDay($now)) {
            return false;
        }

        if ($this->room) {
            return $this->room->isAttendanceWindowOpen($now);
        }

        return true;
    }
}
