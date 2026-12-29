<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLectureRequest;
use App\Http\Requests\UpdateLectureRequest;
use App\Models\Course;
use App\Models\Lecture;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LectureController extends Controller
{
    // HW4 - Display lectures with scopes and pagination
    public function index(Request $request)
    {
        $studentId = $request->attributes->get('module4_student_id');
        $studentView = $studentId !== null;
        $request->validate([
            'course_id' => $studentView ? 'nullable|integer' : 'nullable|integer|exists:courses,course_id',
            'section_id' => $studentView ? 'nullable|integer' : 'nullable|integer|exists:sections,section_id',
            'instructor_id' => $studentView ? 'nullable|integer' : 'nullable|integer|exists:users,user_id',
            'lecture_date' => 'nullable|date_format:Y-m-d',
            'per_page' => 'nullable|integer|in:5,10,20',
            'search' => 'nullable|string|max:255',
        ]);

        $availableLectures = Lecture::query();
        if ($studentView) {
            $availableLectures->forStudent($studentId);
        }

        $query = (clone $availableLectures)->with(['section', 'course', 'instructor']);

        if ($request->filled('course_id')) {
            $query->byCourse($request->integer('course_id'));
        }

        if ($request->filled('section_id')) {
            $query->bySection($request->integer('section_id'));
        }

        if ($request->filled('instructor_id')) {
            $query->where('instructor_id', $request->integer('instructor_id'));
        }

        if ($request->filled('lecture_date')) {
            $query->byDate($request->input('lecture_date'));
        }

        // HW4 - Apply Text Search Scope
        if ($request->filled('search')) {
            $query->search($request->input('search'));
        }

        $lectures = $query->orderByDesc('lecture_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page') ?: 5)
            ->withQueryString();

        if ($request->ajax()) {
            return view('lectures.results', compact('lectures', 'studentView'));
        }

        $courses = Course::orderBy('course_id');
        $sections = Section::orderBy('section_id');
        if ($studentView) {
            $courses->whereIn('course_id', (clone $availableLectures)->select('course_id'));
            $sections->whereIn('section_id', (clone $availableLectures)->select('section_id'));
        }

        $instructors = User::whereIn('user_id', $availableLectures->select('instructor_id'))
            ->orderBy('full_name')
            ->get();
        $courses = $courses->get();
        $sections = $sections->get();

        return view('lectures.index', compact(
            'lectures',
            'courses',
            'sections',
            'instructors',
            'studentView'
        ));
    }

    // Display the form for creating a lecture
    public function create()
    {
        $sections = Section::orderBy('section_id')->get();
        $courses = Course::orderBy('course_id')->get();
        $instructors = User::whereIn('user_id', Section::query()->select('instructor_id'))->orderBy('full_name')->get();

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
    public function show(Request $request, int $id)
    {
        $studentId = $request->attributes->get('module4_student_id');
        $studentView = $studentId !== null;
        $query = Lecture::with(['section', 'course', 'instructor', 'attendances.student']);

        if ($studentView) {
            $query->forStudent($studentId)
                ->with(['attendances' => fn ($attendance) => $attendance->where('student_id', $studentId)]);
        }

        $lecture = $query->findOrFail($id);

        return view('lectures.show', compact('lecture', 'studentView'));
    }

    // Display the form for editing a lecture
    public function edit(int $id)
    {
        $lecture = Lecture::withExists(['attendances as has_attendance' => fn ($query) => $query->withTrashed()])
            ->findOrFail($id);

        $sections = Section::orderBy('section_id')->get();
        $courses = Course::orderBy('course_id')->get();
        $instructors = User::whereIn('user_id', Section::query()->select('instructor_id'))
            ->orWhere('user_id', $lecture->instructor_id)
            ->orderBy('full_name')
            ->get();

        return view('lectures.edit', compact(
            'lecture',
            'sections',
            'courses',
            'instructors'
        ));
    }

    // Update an existing lecture
    public function update(UpdateLectureRequest $request, Lecture $lecture)
    {
        $data = $request->validated();

        // Share the lecture lock with attendance recording to protect the saved assignment.
        DB::transaction(function () use ($lecture, $data) {
            $lecture = Lecture::lockForUpdate()->findOrFail($lecture->getKey());
            $lecture->fill($data);

            if ($lecture->isDirty(['lecture_date', 'section_id', 'course_id', 'instructor_id'])
                && $lecture->attendances()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'section_id' => 'The date, section, course and instructor cannot change after attendance has been recorded.',
                ]);
            }

            $lecture->save();
        });

        return redirect()
            ->route('lectures.index')
            ->with('success', 'Lecture updated successfully.');
    }

    // HW4 - Soft delete a lecture
    public function destroy(int $id)
    {
        // Hold the lecture lock until the attendance check and deletion finish.
        $deleted = DB::transaction(function () use ($id) {
            $lecture = Lecture::lockForUpdate()->findOrFail($id);

            return !$lecture->attendances()->withTrashed()->exists() && $lecture->delete();
        });

        if (!$deleted) {
            return redirect()
                ->route('lectures.index')
                ->with('error', 'Cannot delete a lecture with attendance records.');
        }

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
