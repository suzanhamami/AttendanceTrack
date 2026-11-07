<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LectureController extends Controller
{
    public function index()
{
    $lectures = [
        ['id' => 1, 'title' => 'Introduction to PHP', 'lecture_date' => '2026-11-01', 'section_id' => 1],
        ['id' => 2, 'title' => 'Laravel Basics', 'lecture_date' => '2026-11-02', 'section_id' => 1],
        ['id' => 3, 'title' => 'Database Design', 'lecture_date' => '2026-11-03', 'section_id' => 2],
        ['id' => 4, 'title' => 'Eloquent Models', 'lecture_date' => '2026-11-04', 'section_id' => 2],
        ['id' => 5, 'title' => 'Web Development', 'lecture_date' => '2026-11-05', 'section_id' => 3],
    ];

    return $lectures;
}
public function show($id)
{
    $lectures = $this->index();

    foreach ($lectures as $lecture) {
        if ($lecture['id'] == $id) {
            return $lecture;
        }
    }

    return ['error' => 'Lecture not found'];
}
public function store(Request $request)
 {
        $lectures = $this->index();

        $newLecture = [
            'id' => count($lectures) + 1,
            'title' => $request->input('title'),
            'lecture_date' => $request->input('lecture_date'),
            'section_id' => $request->input('section_id')
        ];

        $lectures[] = $newLecture;

        return $newLecture;
    }
  public function update(Request $request, $id)
    {
        $lectures = $this->index();

        foreach ($lectures as $index => $lecture) {
            if ($lecture['id'] == $id) {

                $lectures[$index]['title'] = $request->input('title');
                $lectures[$index]['lecture_date'] = $request->input('lecture_date');
                $lectures[$index]['section_id'] = $request->input('section_id');

                return $lectures[$index];
            }
        }

        return ['error' => 'Lecture not found'];
    }
    public function destroy($id)
    {
        $lectures = $this->index();

        foreach ($lectures as $index => $lecture) {
            if ($lecture['id'] == $id) {

                unset($lectures[$index]);

                return ['message' => 'Lecture deleted successfully'];
            }
        }

        return ['error' => 'Lecture not found'];
    }
}
