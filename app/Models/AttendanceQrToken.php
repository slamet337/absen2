<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceQrToken extends Model
{
    public const SCOPE_ROOM = 'room';
    public const SCOPE_ALL = 'all';
    public const MODE_HYBRID = 'hybrid';

    protected $fillable = [
        'activity_id',
        'scope',
        'room_id',
        'attendance_session_id',
        'session_number',
        'mode',
        'token',
        'duration_minutes',
        'require_gps',
        'expires_at',
        'revoked_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'duration_minutes' => 'integer',
            'require_gps' => 'boolean',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isActive(): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired();
    }

    public function isGlobal(): bool
    {
        return $this->scope === self::SCOPE_ALL || $this->room_id === null;
    }

    public function modeBadgeClass(): string
    {
        return match ($this->mode) {
            'offline' => 'warning',
            'online' => 'info',
            default => 'primary',
        };
    }

    public function modeLabel(): string
    {
        return match ($this->mode) {
            'offline' => 'OFFLINE (TATAP MUKA)',
            'online' => 'ONLINE (ZOOM / MEET)',
            default => 'BERSAMAAN (OFFLINE & ONLINE)',
        };
    }

    public function remainingSeconds(): int
    {
        if (! $this->isActive()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }
}
