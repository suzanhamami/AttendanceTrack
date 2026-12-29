<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;

class Attendance extends Model
{
    use SoftDeletes;

    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    protected $table = 'attendances';

    protected $fillable = [
        'lecture_id',
        'student_id',
        'status',
        'notes',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    // HW4 - Model Events

    protected static function booted(): void
    {
        static::creating(function (Attendance $attendance) {
            $attendance->recorded_at ??= now();
        });

        static::created(function (Attendance $attendance) {
            Log::info('Attendance recorded', [
                'attendance_id' => $attendance->id,
                'lecture_id' => $attendance->lecture_id,
                'student_id' => $attendance->student_id,
                'status' => $attendance->status,
            ]);
        });

        static::updated(function (Attendance $attendance) {
            Log::info('Attendance updated', [
                'attendance_id' => $attendance->id,
                'lecture_id' => $attendance->lecture_id,
                'student_id' => $attendance->student_id,
                'status' => $attendance->status,
                'changed_fields' => array_keys($attendance->getChanges()),
            ]);
        });

        static::deleted(function (Attendance $attendance) {
            Log::info(
                $attendance->isForceDeleting()
                    ? 'Attendance permanently deleted'
                    : 'Attendance soft deleted',
                [
                    'attendance_id' => $attendance->id,
                    'lecture_id' => $attendance->lecture_id,
                    'student_id' => $attendance->student_id,
                ]
            );
        });

        static::restored(function (Attendance $attendance) {
            Log::info('Attendance restored', [
                'attendance_id' => $attendance->id,
                'lecture_id' => $attendance->lecture_id,
                'student_id' => $attendance->student_id,
            ]);
        });
    }

    // Relationships

    public function lecture()
    {
        return $this->belongsTo(Lecture::class, 'lecture_id', 'id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function canBeEdited(): bool
    {
        return $this->recorded_at !== null && $this->recorded_at->gte(now()->subHours(24));
    }

    // HW4 - Local Query Scopes

    public function scopeByStatus(Builder $query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByLecture(Builder $query, int $lectureId)
    {
        return $query->where('lecture_id', $lectureId);
    }

    // HW4 - Text Search Scope
    public function scopeSearch(Builder $query, string $search)
    {
        return $query->whereHas('student', function (Builder $studentQuery) use ($search) {
            $studentQuery->where('full_name', 'like', '%'.$search.'%');
        });
    }
}
