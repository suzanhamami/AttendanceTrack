<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lecture extends Model
{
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
}

