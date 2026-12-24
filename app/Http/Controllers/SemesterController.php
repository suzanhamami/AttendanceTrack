<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\Course;
use Illuminate\Http\Request;

class SemesterController extends Controller
{
    public function index()
    {
        $semesters = Semester::orderBy('semester_id', 'desc')->paginate(10);
        return view('semesters.index', compact('semesters'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'semester_name' => 'required|string|min:2|max:50|unique:semesters,semester_name',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after:start_date',
        ]);

        Semester::create($validated);

        return redirect()->route('semesters.index')->with('success', 'Semester added successfully.');
    }

    public function update(Request $request, Semester $semester)
    {
        $validated = $request->validate([
            'semester_name' => 'required|string|min:2|max:50|unique:semesters,semester_name,' . $semester->semester_id . ',semester_id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after:start_date',
        ]);

        $semester->update($validated);

        return redirect()->route('semesters.index')->with('success', 'Semester updated successfully.');
    }

    public function destroy(Semester $semester)
    {
        // Prevent deleting a semester that still has courses linked to it
        if (Course::where('semester_id', $semester->semester_id)->exists()) {
            return back()->with('error', 'Cannot delete semester: it has courses assigned to it.');
        }

        $semester->delete();
        return redirect()->route('semesters.index')->with('success', 'Semester deleted successfully.');
    }
}