<?php
namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;  
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;                                                           /**
 * Project: AttendanceTrack - Module 2 (Course Management)
 * Student Name: [Louay Arnaba Khordaji]
 * Student ID: [202310241]
 * Course: Web Programming 2 (WP2) - Dr. Abdo Khoury
 */

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $query = Course::with(['department', 'instructor', 'semester', 'prerequisite']);

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('semester_id')) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->filled('academic_year')) {
            $query->where('academic_year', 'like', '%' . $request->academic_year . '%');
        }

        $courses = $query->paginate(10);
        $departments = Department::all();
        $semesters = Semester::all();

        return view('courses.index', compact('courses', 'departments', 'semesters'));
    }

   public function create()
    {
        $departments = Department::all();
        $semesters = Semester::all();
        $instructors = User::where('status', 'active')->get();
        $prerequisites = Course::where('status', 'active')->get();

        return view('courses.create', compact('departments', 'semesters', 'instructors', 'prerequisites'));
    }

  public function store(StoreCourseRequest $request)
{
    $validated = $request->validated();
    $validated['status'] = 'active';

    Course::create($validated);

    return redirect()
        ->route('courses.index')
        ->with('success', 'Course added successfully.');
}
    public function show(Course $course)
    {
        $course->load(['department', 'instructor', 'semester', 'prerequisite']);
        return view('courses.show', compact('course'));
    }

   public function edit(Course $course)
    {
        $departments = Department::all();
        $semesters = Semester::all();
        $instructors = User::where('status', 'active')->get();
        $prerequisites = Course::where('course_id', '!=', $course->course_id)->where('status', 'active')->get();

        return view('courses.edit', compact('course', 'departments', 'semesters', 'instructors', 'prerequisites'));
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

        return redirect()->route('courses.index')->with('success', 'Course status updated successfully.');
    }

   public function destroy(Course $course)
    {
        if (Course::where('prerequisite_id', $course->course_id)->exists()) {
            return back()->with('error', 'Cannot delete course: it is a prerequisite for another course.');
        }

        $course->delete();
        return redirect()->route('courses.index')->with('success', 'Course deleted successfully.');
    }
}