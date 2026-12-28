<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Custom items per page (5, 10, or 20)
        $perPage = in_array((int) $request->input('per_page', 10), [5, 10, 20])
            ? (int) $request->input('per_page', 10)
            : 10;

        // Multi-filter search using chained Local Scopes + Pagination
        $courses = Course::with(['instructor', 'semester', 'prerequisite'])
            ->search($request->search)
            ->ofSemester($request->semester_id)
            ->ofInstructor($request->instructor_id)
            ->ofYear($request->academic_year)
            ->paginate($perPage);

        // If the request comes from jQuery Ajax, return only the table HTML partial
        if ($request->ajax()) {
            return view('courses.partials.table', compact('courses'))->render();
        }

        // Query Builder: count courses per academic year
        $countsByYear = DB::table('courses')
            ->whereNull('deleted_at')
            ->select('academic_year', DB::raw('count(*) as total'))
            ->groupBy('academic_year')
            ->get();

        // Query Builder with JOIN: count courses per semester (Axis 5)
        $countsBySemester = DB::table('courses')
            ->join('semesters', 'courses.semester_id', '=', 'semesters.semester_id')
            ->whereNull('courses.deleted_at')
            ->select('semesters.semester_name as semester', DB::raw('count(*) as total'))
            ->groupBy('semesters.semester_name')
            ->get();

        $semesters = Semester::all();
        $instructors = User::where('status', 'active')
    ->where('department_id', 4) // Lectures & Attendance (Instructors block)
    ->whereHas('role', fn($q) => $q->where('role_name', '!=', 'student'))
    ->get();

        return view('courses.index', compact(
            'courses',
            'semesters',
            'instructors',
            'countsByYear',
            'countsBySemester',
            'perPage'
        ));
    }

    public function create()
    {
        $semesters = Semester::all();
        $instructors = User::where('status', 'active')
            ->where('department_id', 4) // Lectures & Attendance (Instructors block)
            ->whereHas('role', fn($q) => $q->where('role_name', '!=', 'student'))
            ->get();
        $prerequisites = Course::active()->get(); // Using scopeActive()

        return view('courses.create', compact('semesters', 'instructors', 'prerequisites'));
    }

    public function store(StoreCourseRequest $request)
    {
        $validated = $request->validated();
        $validated['department_id'] = 2; // Courses & Subjects block

        // Default status and trimming are handled automatically by Model Events in Course::booted()
        Course::create($validated);

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course added successfully.');
    }

    public function show(Course $course)
    {
        $course->load(['instructor', 'semester', 'prerequisite']);
        return view('courses.show', compact('course'));
    }

    public function edit(Course $course)
    {
        $semesters = Semester::all();
        $instructors = User::where('status', 'active')
            ->whereHas('role', fn($q) => $q->where('role_name', '!=', 'student'))
            ->get();
        $prerequisites = Course::where('course_id', '!=', $course->course_id)->active()->get();

        return view('courses.edit', compact('course', 'semesters', 'instructors', 'prerequisites'));
    }

    public function update(UpdateCourseRequest $request, Course $course)
    {
        $validated = $request->validated();

        // Prevent a course from being set as its own prerequisite
        if (!empty($validated['prerequisite_id']) && $validated['prerequisite_id'] == $course->course_id) {
            return back()
                ->withInput()
                ->withErrors(['prerequisite_id' => 'A course cannot be a prerequisite of itself.']);
        }

        $course->update($validated);

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }

    public function toggleStatus(Course $course)
    {
        $course->status = ($course->status === 'active') ? 'inactive' : 'active';
        $course->save();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course status updated successfully.');
    }

   public function destroy(Course $course)
{
    if (Course::where('prerequisite_id', $course->course_id)->exists()) {
        return back()->with('error', 'Cannot delete course: it is a prerequisite for another course.');
    }

    if (Schema::hasTable('sections') && DB::table('sections')->where('course_id', $course->course_id)->exists()) {
        return back()->with('error', 'Cannot delete course: it is linked to one or more sections.');
    }

    if (Schema::hasTable('lectures') && DB::table('lectures')->where('course_id', $course->course_id)->exists()) {
        return back()->with('error', 'Cannot delete course: it is linked to one or more lectures.');
    }

    $course->delete();

    return redirect()
        ->route('courses.index')
        ->with('success', 'Course deleted successfully.');
}

    public function trash()
    {
        $courses = Course::onlyTrashed()
            ->with(['instructor', 'semester'])
            ->paginate(10);

        return view('courses.trash', compact('courses'));
    }

    // Restore a soft-deleted course
    public function restore($id)
    {
        $course = Course::onlyTrashed()->findOrFail($id);
        $course->restore();

        return redirect()
            ->route('courses.trash')
            ->with('success', 'Course restored successfully.');
    }

    // Permanently delete a soft-deleted course
    public function forceDelete($id)
    {
        $course = Course::onlyTrashed()->findOrFail($id);
        $course->forceDelete();

        return redirect()
            ->route('courses.trash')
            ->with('success', 'Course permanently deleted.');
    }
}