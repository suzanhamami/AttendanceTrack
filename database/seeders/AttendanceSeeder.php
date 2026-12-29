<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Lecture;
use App\Models\Attendance;
use App\Models\Student;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $records = [
            [
                'lecture' => 'Introduction to PHP',
                'student' => '20260001',
                'status' => 'present',
                'notes' => 'Attended on time',
            ],
            [
                'lecture' => 'Introduction to PHP',
                'student' => '20260002',
                'status' => 'absent',
                'notes' => 'Student was absent',
            ],
            [
                'lecture' => 'Laravel Basics',
                'student' => '20260001',
                'status' => 'late',
                'notes' => 'Arrived late',
            ],
            [
                'lecture' => 'Laravel Basics',
                'student' => '20260002',
                'status' => 'excused',
                'notes' => 'Excused absence',
            ],
            [
                'lecture' => 'Eloquent Models',
                'student' => '20260001',
                'status' => 'present',
                'notes' => 'Attended on time',
            ],
        ];

        foreach ($records as $record) {
            $lecture = Lecture::withTrashed()->where(
                'title',
                $record['lecture']
            )->firstOrFail();

            $student = Student::where(
                'university_id',
                $record['student']
            )->firstOrFail();

            if ($lecture->trashed() || !$lecture->hasEnrolledStudent($student->getKey())) {
                continue;
            }

            Attendance::withTrashed()->firstOrCreate(
                [
                    'lecture_id' => $lecture->getKey(),
                    'student_id' => $student->getKey(),
                ],
                [
                    'status' => $record['status'],
                    'notes' => $record['notes'],
                ]
            );
        }
    }
}

