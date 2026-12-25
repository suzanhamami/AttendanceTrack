<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Lecture;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    // Display attendance records with filters and pagination
    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:present,absent,late,excused',
            'lecture_id' => 'nullable|integer',
            'per_page' => 'nullable|integer|in:5,10,20',
            'search' => 'nullable|string|max:255',
        ]);
        $query = Attendance::with([
            'lecture',
            'student',
        ]);

        if ($request->filled('status')) {
            $query->byStatus($request->input('status'));
        }

        if ($request->filled('lecture_id')) {
            $query->byLecture($request->integer('lecture_id'));
        }

        // HW4 - Apply Text Search Scope
        if ($request->filled('search')) {
            $query->search($request->input('search'));
        }

        $perPage = $request->filled('per_page')
    ? $request->integer('per_page')
    : 5;

        $attendances = $query->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $lectures = Lecture::orderBy('lecture_date', 'desc')->get();

        return view('attendances.index', compact(
            'attendances',
            'lectures'
        ));
    }

    // Show the create attendance form
    public function create()
    {
        $lectures = Lecture::orderBy('lecture_date', 'desc')->get();
        $students = Student::orderBy('student_id')->get();

        return view('attendances.create', compact(
            'lectures',
            'students'
        ));
    }

    // Store attendance
    public function store(StoreAttendanceRequest $request)
    {
        Attendance::create($request->validated());

        return redirect()->route('attendances.index')
            ->with('success', 'Attendance recorded successfully.');
    }

    // Display one attendance record
    public function show(int $id)
    {
        $attendance = Attendance::with([
            'lecture',
            'student',
        ])->findOrFail($id);

        return view('attendances.show', compact('attendance'));
    }

    // Show the edit attendance form
    public function edit(int $id)
    {
        $attendance = Attendance::with([
            'lecture',
            'student',
        ])->findOrFail($id);

        return view('attendances.edit', compact('attendance'));
    }

    // Update attendance
    public function update(UpdateAttendanceRequest $request, int $id)
    {
        $attendance = Attendance::findOrFail($id);

        $attendance->update($request->validated());

        return redirect()
            ->route('attendances.index')
            ->with('success', 'Attendance updated successfully.');
    }

    // Soft delete an attendance record
    public function destroy(int $id)
    {
        $attendance = Attendance::findOrFail($id);

        $attendance->delete();

        return redirect()
            ->route('attendances.index')
            ->with('success', 'Attendance moved to Deleted Records successfully.');
    }

    // HW4 - Display soft-deleted attendance records
    public function trash()
    {
        $attendances = Attendance::onlyTrashed()
            ->with(['lecture', 'student'])
            ->orderBy('deleted_at', 'desc')
            ->paginate(5);

        return view('attendances.trash', compact('attendances'));
    }

    // HW4 - Restore a deleted attendance record
    public function restore(int $id)
    {
        $attendance = Attendance::onlyTrashed()->findOrFail($id);

        $attendance->restore();

        return redirect()
            ->route('attendances.trash')
            ->with('success', 'Attendance restored successfully.');
    }

    // HW4 - Permanently delete an attendance record
    public function forceDelete(int $id)
    {
        $attendance = Attendance::onlyTrashed()->findOrFail($id);

        $attendance->forceDelete();

        return redirect()
            ->route('attendances.trash')
            ->with('success', 'Attendance permanently deleted.');
    }

    // HW4 - Advanced Query Builder
    public function statistics(Request $request)
    {
        $request->validate([
            'lecture_id' => 'nullable|integer|exists:lectures,id,deleted_at,NULL',
        ]);

        // Retrieve available lectures
        $lectures = Lecture::with(['course', 'section'])
            ->orderBy('lecture_date', 'desc')
            ->get();

        $selectedLecture = null;
        $totalStudents = 0;
        $present = 0;
        $absent = 0;
        $late = 0;
        $excused = 0;
        $notRecorded = 0;
        $presentRate = 0;
        $recordedRate = 0;
        $studentStatistics = collect();
        $averagePerLecture = 0;
        $totalSectionRecords = 0;

        if ($request->filled('lecture_id')) {

            $selectedLecture = Lecture::with(['course', 'section'])
                ->findOrFail($request->integer('lecture_id'));

            // Many-to-Many - Students enrolled in the lecture's section
            $totalStudents = $selectedLecture->section
                ->students()
                ->count();

            // Query Builder - Retrieve enrolled students and attendance
            $studentStatistics = DB::table('student_section')
                ->join(
                    'students',
                    'student_section.student_id',
                    '=',
                    'students.student_id'
                )
                ->leftJoin('attendances', function ($join) use ($selectedLecture) {
                    $join->on(
                        'students.student_id',
                        '=',
                        'attendances.student_id'
                    )
                        ->where('attendances.lecture_id', $selectedLecture->id)
                        ->whereNull('attendances.deleted_at');
                })
                ->where(
                    'student_section.section_id',
                    $selectedLecture->section_id
                )
                ->select(
                    'students.student_id',
                    'students.full_name',
                    'attendances.status',
                    'attendances.recorded_at'
                )
                ->orderBy('students.full_name')
                ->get();

            // Query Builder - Group attendance records by status
            $statusCounts = DB::table('attendances')
                ->join('student_section', function ($join) use ($selectedLecture) {
                    $join->on(
                        'attendances.student_id',
                        '=',
                        'student_section.student_id'
                    )
                        ->where(
                            'student_section.section_id',
                            $selectedLecture->section_id
                        );
                })
                ->where('attendances.lecture_id', $selectedLecture->id)
                ->whereNull('attendances.deleted_at')
                ->select(
                    'attendances.status',
                    DB::raw('COUNT(*) as total')
                )
                ->groupBy('attendances.status')
                ->pluck('total', 'status');

            $present = $statusCounts->get('present', 0);
            $absent = $statusCounts->get('absent', 0);
            $late = $statusCounts->get('late', 0);
            $excused = $statusCounts->get('excused', 0);

            $totalRecorded = $present + $absent + $late + $excused;

            $notRecorded = max(0, $totalStudents - $totalRecorded);

            // Calculate percentages
            if ($totalStudents > 0) {
                $presentRate = round(
                    ($present / $totalStudents) * 100,
                    2
                );

                $recordedRate = round(
                    ($totalRecorded / $totalStudents) * 100,
                    2
                );
            }

            // HW4 - Subquery: Attendance counts per lecture
            $recordsPerLecture = DB::table('lectures')
                ->leftJoin('attendances', function ($join) {
                    $join->on(
                        'lectures.id',
                        '=',
                        'attendances.lecture_id'
                    )->whereNull('attendances.deleted_at');
                })
                ->where('lectures.section_id', $selectedLecture->section_id)
                ->whereNull('lectures.deleted_at')
                ->select(
                    'lectures.id',
                    DB::raw('COUNT(attendances.id) as total')
                )
                ->groupBy('lectures.id');

            // AVG - Average attendance records per lecture
            $averagePerLecture = round(
                DB::query()
                    ->fromSub($recordsPerLecture, 'lecture_totals')
                    ->avg('total') ?? 0,
                2
            );

            // SUM - Total attendance records across the section
            $totalSectionRecords = DB::query()
                ->fromSub($recordsPerLecture, 'lecture_totals')
                ->sum('total');
        }

        return view('attendances.statistics', compact(
            'lectures',
            'selectedLecture',
            'totalStudents',
            'present',
            'absent',
            'late',
            'excused',
            'notRecorded',
            'presentRate',
            'recordedRate',
            'studentStatistics',
            'averagePerLecture',
            'totalSectionRecords'
        ));
    }
}
