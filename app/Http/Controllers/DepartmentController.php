<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Course;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::orderBy('department_id', 'desc')->paginate(10);
        return view('departments.index', compact('departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'department_name' => 'required|string|min:2|max:100|unique:departments,department_name',
        ]);

        Department::create([
            'department_name' => trim($validated['department_name']),
        ]);

        return redirect()->route('departments.index')->with('success', 'Department added successfully.');
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'department_name' => 'required|string|min:2|max:100|unique:departments,department_name,' . $department->department_id . ',department_id',
        ]);

        $department->update([
            'department_name' => trim($validated['department_name']),
        ]);

        return redirect()->route('departments.index')->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        // Prevent deleting a department that still has courses linked to it
        if (Course::where('department_id', $department->department_id)->exists()) {
            return back()->with('error', 'Cannot delete department: it has courses assigned to it.');
        }

        $department->delete();
        return redirect()->route('departments.index')->with('success', 'Department deleted successfully.');
    }
}