<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLectureRequest;
use App\Http\Requests\UpdateLectureRequest;
use App\Models\Course;
use App\Models\Lecture;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;

class LectureController extends Controller
{
    // HW4 - Display lectures with scopes and pagination
    public function index(Request $request)
    {
        $request->validate([
            'course_id' => 'nullable|integer',
            'section_id' => 'nullable|integer',
            'lecture_date' => 'nullable|date_format:Y-m-d',
            'per_page' => 'nullable|integer|in:5,10,20',
            'search' => 'nullable|string|max:255',
        ]);

        $query = Lecture::with([
            'section',
            'course',
            'instructor',
        ]);

        if ($request->filled('course_id')) {
            $query->byCourse($request->integer('course_id'));
        }

        if ($request->filled('section_id')) {
            $query->bySection($request->integer('section_id'));
        }

        if ($request->filled('lecture_date')) {
            $query->byDate($request->input('lecture_date'));
        }

        // HW4 - Apply Text Search Scope
        if ($request->filled('search')) {
            $query->search($request->input('search'));
        }

        $perPage = $request->filled('per_page')
    ? $request->integer('per_page')
    : 5;

        $lectures = $query->orderBy('lecture_date', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $courses = Course::orderBy('course_id')->get();
        $sections = Section::orderBy('section_id')->get();

        return view('lectures.index', compact(
            'lectures',
            'courses',
            'sections'
        ));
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

    // Save a new lecture
    public function store(StoreLectureRequest $request)
    {
        $data = $request->validated();

        Lecture::create($data);

        return redirect()
            ->route('lectures.index')
            ->with('success', 'Lecture created successfully.');
    }

    // Display lecture details
    public function show(int $id)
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
    public function edit(int $id)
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

    // Update an existing lecture
    public function update(UpdateLectureRequest $request, int $id)
    {
        $lecture = Lecture::findOrFail($id);

        $data = $request->validated();

        $lecture->update($data);

        return redirect()
            ->route('lectures.index')
            ->with('success', 'Lecture updated successfully.');
    }

    // HW4 - Soft delete a lecture
    public function destroy(int $id)
    {
        $lecture = Lecture::findOrFail($id);

        if ($lecture->attendances()->withTrashed()->exists()) {
            return redirect()
                ->route('lectures.index')
                ->with('error', 'Cannot delete a lecture with attendance records.');
        }

        $lecture->delete();

        return redirect()
            ->route('lectures.index')
            ->with('success', 'Lecture moved to trash successfully.');
    }

    // HW4 - Display soft-deleted lectures
    public function trash()
    {
        $lectures = Lecture::onlyTrashed()
            ->with(['section', 'course', 'instructor'])
            ->orderBy('deleted_at', 'desc')
            ->paginate(5);

        return view('lectures.trash', compact('lectures'));
    }

    // HW4 - Restore a deleted lecture
    public function restore(int $id)
    {
        $lecture = Lecture::onlyTrashed()->findOrFail($id);

        $lecture->restore();

        return redirect()
            ->route('lectures.trash')
            ->with('success', 'Lecture restored successfully.');
    }

    // HW4 - Permanently delete a lecture
    public function forceDelete(int $id)
    {
        $lecture = Lecture::onlyTrashed()->findOrFail($id);

        if ($lecture->attendances()->withTrashed()->exists()) {
            return redirect()
                ->route('lectures.trash')
                ->with('error', 'Cannot permanently delete a lecture with attendance records.');
        }

        $lecture->forceDelete();

        return redirect()
            ->route('lectures.trash')
            ->with('success', 'Lecture permanently deleted.');
    }
}
