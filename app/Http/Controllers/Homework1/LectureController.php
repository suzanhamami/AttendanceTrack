<?php

namespace App\Http\Controllers\Homework1;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;


class LectureController extends Controller
{
    private function getLectures(Request $request)
    {
        if (!$request->session()->has('hw1_lectures')) {
            $request->session()->put('hw1_lectures', [
                ['id' => 1, 'title' => 'Introduction to PHP', 'lecture_date' => '2026-11-01', 'section_id' => 1],
                ['id' => 2, 'title' => 'Laravel Basics', 'lecture_date' => '2026-11-02', 'section_id' => 1],
                ['id' => 3, 'title' => 'Database Design', 'lecture_date' => '2026-11-03', 'section_id' => 2],
                ['id' => 4, 'title' => 'Eloquent Models', 'lecture_date' => '2026-11-04', 'section_id' => 2],
                ['id' => 5, 'title' => 'Web Development', 'lecture_date' => '2026-11-05', 'section_id' => 3],
            ]);
        }

        return $request->session()->get('hw1_lectures');
    }

    public function index(Request $request)
    {
        return response()->json($this->getLectures($request));
    }

    public function show(Request $request, $id)
    {
        foreach ($this->getLectures($request) as $lecture) {
            if ($lecture['id'] == $id) {
                return response()->json($lecture);
            }
        }

        return response()->json(['error' => 'Lecture not found'], 404);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|between:3,200',
            'lecture_date' => 'required|date',
            'section_id' => 'required|integer|min:1',
        ]);

        $lectures = $this->getLectures($request);

        $newLecture = [
            'id' => empty($lectures) ? 1 : max(array_column($lectures, 'id')) + 1,
            'title' => $data['title'],
            'lecture_date' => $data['lecture_date'],
            'section_id' => $data['section_id'],
        ];

        $lectures[] = $newLecture;
        $request->session()->put('hw1_lectures', $lectures);

        return response()->json($newLecture, 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'title' => 'required|string|between:3,200',
            'lecture_date' => 'required|date',
            'section_id' => 'required|integer|min:1',
        ]);

        $lectures = $this->getLectures($request);

        foreach ($lectures as $index => $lecture) {
            if ($lecture['id'] == $id) {
                $lectures[$index] = array_merge($lecture, $data);
                $request->session()->put('hw1_lectures', $lectures);

                return response()->json($lectures[$index]);
            }
        }

        return response()->json(['error' => 'Lecture not found'], 404);
    }

    public function destroy(Request $request, $id)
    {
        $lectures = $this->getLectures($request);

        foreach ($lectures as $index => $lecture) {
            if ($lecture['id'] == $id) {
                unset($lectures[$index]);

                $request->session()->put(
                    'hw1_lectures',
                    array_values($lectures)
                );

                return response()->json([
                    'message' => 'Lecture deleted successfully'
                ]);
            }
        }

        return response()->json(['error' => 'Lecture not found'], 404);
    }
}
