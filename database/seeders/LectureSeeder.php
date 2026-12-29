<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Lecture;
use App\Models\Section;

class LectureSeeder extends Seeder
{
    public function run(): void
    {
        $section1 = Section::where('section_name', 'Sec-1 (Web 1)')->firstOrFail();
        $section2 = Section::where('section_name', 'Sec-1 (Web 2)')->firstOrFail();

        $lectures = [
            [
                'title' => 'Introduction to PHP',
                'lecture_date' => '2026-11-01',
                'lecture_time' => '09:00:00',
                'duration' => 90,
                'section' => $section1,
            ],
            [
                'title' => 'Laravel Basics',
                'lecture_date' => '2026-11-02',
                'lecture_time' => '10:00:00',
                'duration' => 90,
                'section' => $section1,
            ],
            [
                'title' => 'Database Design',
                'lecture_date' => '2026-11-03',
                'lecture_time' => '11:00:00',
                'duration' => 60,
                'section' => $section1,
            ],
            [
                'title' => 'Eloquent Models',
                'lecture_date' => '2026-11-04',
                'lecture_time' => '09:00:00',
                'duration' => 90,
                'section' => $section2,
            ],
            [
                'title' => 'Web Development',
                'lecture_date' => '2026-11-05',
                'lecture_time' => '12:00:00',
                'duration' => 60,
                'section' => $section2,
            ],
        ];

        foreach ($lectures as $item) {
            $section = $item['section'];

            Lecture::withTrashed()->firstOrCreate(
                [
                    'title' => $item['title'],
                    'lecture_date' => $item['lecture_date'],
                    'section_id' => $section->getKey(),
                ],
                [
                    'lecture_time' => $item['lecture_time'],
                    'duration' => $item['duration'],
                    'course_id' => $section->course_id,
                    'instructor_id' => $section->instructor_id,
                ]
            );
        }
    }
}

