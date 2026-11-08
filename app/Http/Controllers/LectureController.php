<?php

namespace App\Http\Controllers;


use App\Models\Lecture;
use App\Models\Section;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LectureController extends Controller
{
    // Display all lectures from MySQL
    public function index()
    {
        $lectures = Lecture::with([
            'section',
            'course',
            'instructor',
        ])->orderBy('lecture_date', 'desc')->get();

        return view('lectures.index', compact('lectures'));
    }

    // Display the form for creating a lecture
    public function create()
    {
       $sections = Section::orderBy('section_id')->get();
$courses = Course::orderBy('course_id')->get();
$instructors = User::orderBy('user_id')->get();
        return view('lectures.create', compact(
            'sections',
            'courses',
            'instructors'
        ));
    }

    // Save a new lecture to MySQL
    public function store(Request $request)
    {
        $data = $this->validateLecture($request);

        Lecture::create($data);

        return redirect()
            ->route('lectures.index')
            ->with('success', 'Lecture created successfully.');
    }

    // Display the details of one lecture
    public function show($id)
    {
        $lecture = Lecture::with([
            'section',
            'course',
            'instructor',
            'attendances.student',
        ])->findOrFail($id);

        return view('lectures.show', compact('lecture'));
    }

    // Display the form for editing a lecture
   
public function edit($id)
{
    $lecture = Lecture::findOrFail($id);

    $sections = Section::orderBy('section_id')->get();
    $courses = Course::orderBy('course_id')->get();
    $instructors = User::orderBy('user_id')->get();

    return view('lectures.edit', compact(
        'lecture',
        'sections',
        'courses',
        'instructors'
    ));
}


    // Update an existing lecture in MySQL
    public function update(Request $request, $id)
    {
        $lecture = Lecture::findOrFail($id);

        $data = $this->validateLecture($request);

        $lecture->update($data);

        return redirect()
            ->route('lectures.index')
            ->with('success', 'Lecture updated successfully.');
    }

    // Delete a lecture if no attendance records are linked
    public function destroy($id)
    {
        $lecture = Lecture::findOrFail($id);

        if ($lecture->attendances()->exists()) {
            return redirect()
                ->route('lectures.index')
                ->with('error', 'Cannot delete a lecture with attendance records.');
        }

        $lecture->delete();

        return redirect()
            ->route('lectures.index')
            ->with('success', 'Lecture deleted successfully.');
    }

    // Validate lecture information
    private function validateLecture(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|between:3,200',
            'lecture_date' => 'required|date',
            'lecture_time' => 'required|date_format:H:i',
            'duration' => 'required|integer|min:1',
            'section_id' => [
                'required',
                Rule::exists('sections', 'section_id'),
            ],
            'course_id' => [
                'required',
                Rule::exists('courses', 'course_id'),
            ],
            'instructor_id' => [
                'required',
                Rule::exists('users', 'user_id'),
            ],
        ]);

        $section = Section::findOrFail($data['section_id']);

        // Make sure the selected course belongs to the section
        if ((int) $section->course_id !== (int) $data['course_id']) {
            throw ValidationException::withMessages([
                'course_id' => 'The course must match the selected section.',
            ]);
        }

        // Make sure the instructor matches the section
        if ((int) $section->instructor_id !== (int) $data['instructor_id']) {
            throw ValidationException::withMessages([
                'instructor_id' => 'The instructor must match the selected section.',
            ]);
        }

        return $data;
    }
}

// ===== HOMEWORK 1 - ORIGINAL FAKE DATA CRUD =====
// <?php
// 
// namespace App\Http\Controllers\Homework1;
// use App\Http\Controllers\Controller;
// 
// use Illuminate\Http\Request;
// 
// 
// class LectureController extends Controller
// {
//     private function getLectures(Request $request)
//     {
//         if (!$request->session()->has('hw1_lectures')) {
//             $request->session()->put('hw1_lectures', [
//                 ['id' => 1, 'title' => 'Introduction to PHP', 'lecture_date' => '2026-11-01', 'section_id' => 1],
//                 ['id' => 2, 'title' => 'Laravel Basics', 'lecture_date' => '2026-11-02', 'section_id' => 1],
//                 ['id' => 3, 'title' => 'Database Design', 'lecture_date' => '2026-11-03', 'section_id' => 2],
//                 ['id' => 4, 'title' => 'Eloquent Models', 'lecture_date' => '2026-11-04', 'section_id' => 2],
//                 ['id' => 5, 'title' => 'Web Development', 'lecture_date' => '2026-11-05', 'section_id' => 3],
//             ]);
//         }
// 
//         return $request->session()->get('hw1_lectures');
//     }
// 
//     public function index(Request $request)
//     {
//         return response()->json($this->getLectures($request));
//     }
// 
//     public function show(Request $request, $id)
//     {
//         foreach ($this->getLectures($request) as $lecture) {
//             if ($lecture['id'] == $id) {
//                 return response()->json($lecture);
//             }
//         }
// 
//         return response()->json(['error' => 'Lecture not found'], 404);
//     }
// 
//     public function store(Request $request)
//     {
//         $data = $request->validate([
//             'title' => 'required|string|between:3,200',
//             'lecture_date' => 'required|date',
//             'section_id' => 'required|integer|min:1',
//         ]);
// 
//         $lectures = $this->getLectures($request);
// 
//         $newLecture = [
//             'id' => empty($lectures) ? 1 : max(array_column($lectures, 'id')) + 1,
//             'title' => $data['title'],
//             'lecture_date' => $data['lecture_date'],
//             'section_id' => $data['section_id'],
//         ];
// 
//         $lectures[] = $newLecture;
//         $request->session()->put('hw1_lectures', $lectures);
// 
//         return response()->json($newLecture, 201);
//     }
// 
//     public function update(Request $request, $id)
//     {
//         $data = $request->validate([
//             'title' => 'required|string|between:3,200',
//             'lecture_date' => 'required|date',
//             'section_id' => 'required|integer|min:1',
//         ]);
// 
//         $lectures = $this->getLectures($request);
// 
//         foreach ($lectures as $index => $lecture) {
//             if ($lecture['id'] == $id) {
//                 $lectures[$index] = array_merge($lecture, $data);
//                 $request->session()->put('hw1_lectures', $lectures);
// 
//                 return response()->json($lectures[$index]);
//             }
//         }
// 
//         return response()->json(['error' => 'Lecture not found'], 404);
//     }
// 
//     public function destroy(Request $request, $id)
//     {
//         $lectures = $this->getLectures($request);
// 
//         foreach ($lectures as $index => $lecture) {
//             if ($lecture['id'] == $id) {
//                 unset($lectures[$index]);
// 
//                 $request->session()->put(
//                     'hw1_lectures',
//                     array_values($lectures)
//                 );
// 
//                 return response()->json([
//                     'message' => 'Lecture deleted successfully'
//                 ]);
//             }
//         }
// 
//         return response()->json(['error' => 'Lecture not found'], 404);
//     }
// }
// 
// ===== END HOMEWORK 1 =====
