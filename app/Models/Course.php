<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes; 

    protected $primaryKey = 'course_id';
    protected $fillable = [
        'course_name',
        'course_code',
        'credit_hours',
        'department_id',
        'instructor_id',
        'semester_id',
        'academic_year',
        'description',
        'prerequisite_id',
        'status',
    ];

    protected $casts = [
        'credit_hours' => 'integer',
    ];

    public function department(): BelongsTo
{
    return $this->belongsTo(Department::class, 'department_id', 'department_id');
}

    public function instructor(): BelongsTo
{
    return $this->belongsTo(User::class, 'instructor_id', 'user_id');
}

public function semester(): BelongsTo
{
    return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
}

    public function prerequisite(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'prerequisite_id', 'course_id');
    }
    protected static function booted()
    {
        // Automatically set default status before creating a new course
        static::creating(function ($course) {
            $course->status = $course->status ?? 'active';
        });

        // Trim extra spaces and standardize course code before saving (create or update)
        static::saving(function ($course) {
            $course->course_name = trim($course->course_name);
            $course->course_code = strtoupper(trim($course->course_code));
        });
    }

    // Local Scopes (PDF Pages 4-5)
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch($query, $search)
    {
        if ($search) {
            return $query->where('course_name', 'like', '%' . $search . '%');
        }
        return $query;
    }

    public function scopeOfDepartment($query, $departmentId)
    {
        if ($departmentId) {
            return $query->where('department_id', $departmentId);
        }
        return $query;
    }

    public function scopeOfSemester($query, $semesterId)
    {
        if ($semesterId) {
            return $query->where('semester_id', $semesterId);
        }
        return $query;
    }

    public function scopeOfYear($query, $year)
    {
        if ($year) {
            return $query->where('academic_year', 'like', '%' . $year . '%');
        }
        return $query;
    }
}