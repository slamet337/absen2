<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MasterStudent extends Model
{
    protected $fillable = [
        'activity_id',
        'nim',
        'name',
        'phone',
        'faculty_id',
        'study_program_id',
        'room_id',
        'scheduled_date',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
        ];
    }

    public function scopeForActivity(Builder $query, ?int $activityId): Builder
    {
        return $activityId ? $query->where('activity_id', $activityId) : $query;
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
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

    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'nim', 'nim');
    }
}
