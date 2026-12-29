<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Lecture extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'lecture_date',
        'lecture_time',
        'duration',
        'section_id',
        'course_id',
        'instructor_id',
    ];

    protected $casts = [
        'lecture_date' => 'date',
        'duration' => 'integer',
    ];

    // HW4 - Model Events

    protected static function booted(): void
    {
        static::created(function (Lecture $lecture) {
            Log::info('Lecture created', [
                'lecture_id' => $lecture->id,
                'title' => $lecture->title,
            ]);
        });

        static::updated(function (Lecture $lecture) {
            Log::info('Lecture updated', [
                'lecture_id' => $lecture->id,
                'title' => $lecture->title,
                'changes' => $lecture->getChanges(),
            ]);
        });

        static::deleted(function (Lecture $lecture) {
            Log::info(
                $lecture->isForceDeleting()
                    ? 'Lecture permanently deleted'
                    : 'Lecture soft deleted',
                [
                    'lecture_id' => $lecture->id,
                    'title' => $lecture->title,
                ]
            );
        });

        static::restored(function (Lecture $lecture) {
            Log::info('Lecture restored', [
                'lecture_id' => $lecture->id,
                'title' => $lecture->title,
            ]);
        });
    }

    // Relationships

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id', 'section_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id', 'user_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'lecture_id', 'id');
    }

    public function hasEnrolledStudent(int $studentId): bool
    {
        return DB::table('student_section')
            ->where('student_id', $studentId)
            ->where('section_id', $this->section_id)
            ->where('registration_date', '<=', $this->lecture_date->toDateString())
            ->exists();
    }

    // HW4 - Local Query Scopes

    public function scopeByCourse(Builder $query, int $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    public function scopeBySection(Builder $query, int $sectionId)
    {
        return $query->where('section_id', $sectionId);
    }

    public function scopeByDate(Builder $query, string $date)
    {
        return $query->whereDate('lecture_date', $date);
    }

    public function scopeForStudent(Builder $query, int $studentId)
    {
        return $query->whereDate('lectures.lecture_date', '<=', today())
            ->whereExists(function ($enrollments) use ($studentId) {
                $enrollments->from('student_section')
                    ->where('student_id', $studentId)
                    ->whereColumn('student_section.section_id', 'lectures.section_id')
                    ->whereColumn('student_section.registration_date', '<=', 'lectures.lecture_date');
            });
    }

    // HW4 - Text Search Scope
    public function scopeSearch(Builder $query, string $search)
    {
        return $query->where('title', 'like', '%'.$search.'%');
    }
}
