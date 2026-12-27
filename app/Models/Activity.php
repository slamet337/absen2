<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Activity extends Model
{
    public const MAX_SESSIONS_LIMIT = 4;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'location',
        'start_date',
        'end_date',
        'max_sessions',
        'requires_statement_pdf',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'max_sessions' => 'integer',
            'requires_statement_pdf' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isPkkmb(): bool
    {
        return str_contains(mb_strtolower($this->name . ' ' . $this->slug, 'UTF-8'), 'pkkmb');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class)->orderBy('session_number');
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

    public function masterStudents(): HasMany
    {
        return $this->hasMany(MasterStudent::class);
    }

    public function certificateTemplate(): HasOne
    {
        return $this->hasOne(CertificateTemplate::class);
    }

    public function qrTokens(): HasMany
    {
        return $this->hasMany(AttendanceQrToken::class);
    }
}
