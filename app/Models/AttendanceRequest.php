<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRequest extends Model
{
    public const MAX_REQUESTS_PER_ACTIVITY = 4;

    public const TYPE_SUSULAN = 'susulan';
    public const TYPE_IZIN = 'izin';
    public const TYPE_SAKIT = 'sakit';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'student_id',
        'activity_id',
        'attendance_session_id',
        'room_id',
        'request_date',
        'session_number',
        'type',
        'reason',
        'attachment_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'session_number' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function mappedAttendanceStatus(): string
    {
        return match ($this->type) {
            self::TYPE_IZIN => Attendance::STATUS_IZIN,
            self::TYPE_SAKIT => Attendance::STATUS_SAKIT,
            default => Attendance::STATUS_HADIR,
        };
    }
}
