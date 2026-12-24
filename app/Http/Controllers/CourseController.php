<?php
namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;  
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest; 
use Illuminate\Support\Facades\DB;                                                          
 

class CourseController extends Controller
{
   public function index(Request $request)
{
    // Custom items per page (5, 10, or 20)
    $perPage = in_array((int) $request->input('per_page', 10), [5, 10, 20])
        ? (int) $request->input('per_page', 10)
        : 10;

    // Multi-filter search using chained Local Scopes + Pagination
    $courses = Course::with(['department', 'instructor', 'semester', 'prerequisite'])
        ->search($request->search)
        ->ofDepartment($request->department_id)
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

    // Query Builder with JOIN: count courses per department (PDF Page 17)
    $countsByDepartment = DB::table('courses')
        ->join('departments', 'courses.department_id', '=', 'departments.department_id')
        ->whereNull('courses.deleted_at')
        ->select('departments.department_name as department', DB::raw('count(*) as total'))
        ->groupBy('departments.department_name')
        ->get();

    $departments = Department::all();
    $semesters = Semester::all();
    $instructors = User::where('status', 'active')->get();

    return view('courses.index', compact(
        'courses',
        'departments',
        'semesters',
        'instructors',
        'countsByYear',
        'countsByDepartment',
        'perPage'
    ));
}

   public function create()
    {
        $departments = Department::all();
    $semesters = Semester::all();
    $instructors = User::where('status', 'active')->get();
    $prerequisites = Course::active()->get(); // Using scopeActive()

    return view('courses.create', compact('departments', 'semesters', 'instructors', 'prerequisites'));
    }

  public function store(StoreCourseRequest $request)
{
   $validated = $request->validated();

    // Default status and trimming are handled automatically by Model Events in Course::booted()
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
        $prerequisites = Course::where('course_id', '!=', $course->course_id)->active()->get();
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
    public function trash()
{
    $courses = Course::onlyTrashed()
        ->with(['department', 'instructor', 'semester'])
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