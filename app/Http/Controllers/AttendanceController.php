<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Lecture;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function absenceReport(Request $request)
    {
        $validated = $request->validate([
            'section_id' => 'nullable|integer|exists:sections,section_id',
        ]);

        $sections = Section::with('course')->orderBy('section_name')->get();
        $sectionId = $validated['section_id'] ?? null;

        $reportQuery = DB::table('student_section as enrollment')
            ->join('students', 'students.student_id', '=', 'enrollment.student_id')
            ->join('sections', 'sections.section_id', '=', 'enrollment.section_id')
            ->join('courses', 'courses.course_id', '=', 'sections.course_id')
            ->select(
                'enrollment.student_section_id',
                'enrollment.student_id',
                'students.full_name',
                'sections.section_name',
                'courses.course_name'
            );

        if ($sectionId) {
            $reportQuery->where('enrollment.section_id', $sectionId);
        }

        $report = $reportQuery
            ->orderBy('students.full_name')
            ->orderBy('enrollment.student_section_id')
            ->paginate(20)
            ->withQueryString();

        if ($report->isNotEmpty()) {
            // Count eligible lectures and recorded statuses for the enrollments on this page.
            $counts = DB::table('student_section as enrollment')
                ->leftJoin('lectures', function ($join) {
                    $join->on('lectures.section_id', '=', 'enrollment.section_id')
                        ->on('lectures.lecture_date', '>=', 'enrollment.registration_date')
                        ->whereDate('lectures.lecture_date', '<=', today())
                        ->whereNull('lectures.deleted_at');
                })
                ->leftJoin('attendances', function ($join) {
                    $join->on('attendances.lecture_id', '=', 'lectures.id')
                        ->on('attendances.student_id', '=', 'enrollment.student_id')
                        ->whereNull('attendances.deleted_at');
                })
                ->whereIn('enrollment.student_section_id', $report->pluck('student_section_id'))
                ->groupBy('enrollment.student_section_id')
                ->select('enrollment.student_section_id')
                ->selectRaw('COUNT(lectures.id) as lecture_count, COUNT(attendances.id) as recorded_count')
                ->selectRaw('SUM(CASE WHEN attendances.status IN (?, ?) THEN 1 ELSE 0 END) as attended_count', ['present', 'late'])
                ->selectRaw('SUM(CASE WHEN attendances.status = ? THEN 1 ELSE 0 END) as absence_count', ['absent'])
                ->selectRaw('SUM(CASE WHEN attendances.status = ? THEN 1 ELSE 0 END) as excused_count', ['excused'])
                ->get()
                ->keyBy('student_section_id');

            foreach ($report as $row) {
                $summary = $counts[$row->student_section_id];
                $row->lecture_count = $summary->lecture_count;
                $row->recorded_count = $summary->recorded_count;
                $row->attended_count = $summary->attended_count;
                $row->absence_count = $summary->absence_count;
                $row->excused_count = $summary->excused_count;
            }
        }

        return view('attendances.absence-report', compact('report', 'sections', 'sectionId'));
    }

    // Display attendance records with filters and pagination
    public function index(Request $request)
    {
        $studentId = $request->attributes->get('module4_student_id');
        $studentView = $studentId !== null;
        $request->validate([
            'status' => ['nullable', Rule::in(Attendance::STATUSES)],
            'lecture_id' => $studentView ? 'nullable|integer' : 'nullable|integer|exists:lectures,id,deleted_at,NULL',
            'course_id' => $studentView ? 'nullable|integer' : 'nullable|integer|exists:courses,course_id',
            'section_id' => $studentView ? 'nullable|integer' : 'nullable|integer|exists:sections,section_id',
            'lecture_date' => 'nullable|date_format:Y-m-d',
            'instructor_id' => $studentView ? 'nullable|integer' : 'nullable|integer|exists:users,user_id',
            'per_page' => 'nullable|integer|in:5,10,20',
            'search' => 'nullable|string|max:255',
        ]);

        $query = Attendance::with(['lecture', 'student'])
            ->join('lectures', 'attendances.lecture_id', '=', 'lectures.id')
            ->select('attendances.*')
            ->whereNull('lectures.deleted_at');

        $availableLectures = Lecture::query();
        if ($studentView) {
            $availableLectures->forStudent($studentId);
            $query->where('attendances.student_id', $studentId)
                ->whereIn('attendances.lecture_id', (clone $availableLectures)->select('lectures.id'));
        }

        if ($request->filled('status')) {
            $query->byStatus($request->input('status'));
        }

        if ($request->filled('lecture_id')) {
            $query->byLecture($request->integer('lecture_id'));
        }

        if ($request->filled('course_id')) {
            $query->where('lectures.course_id', $request->integer('course_id'));
        }

        if ($request->filled('section_id')) {
            $query->where('lectures.section_id', $request->integer('section_id'));
        }

        if ($request->filled('lecture_date')) {
            $query->whereDate('lectures.lecture_date', $request->input('lecture_date'));
        }

        if ($request->filled('instructor_id')) {
            $query->where('lectures.instructor_id', $request->integer('instructor_id'));
        }

        if ($request->filled('search')) {
            if ($studentView) {
                $query->where('lectures.title', 'like', '%'.$request->input('search').'%');
            } else {
                $query->search($request->input('search'));
            }
        }

        $attendances = $query->orderBy('attendances.id', 'desc')
            ->paginate($request->integer('per_page') ?: 5)
            ->withQueryString();

        if ($request->ajax()) {
            return view('attendances.results', compact('attendances', 'studentView'));
        }

        $lectures = (clone $availableLectures)->with(['course', 'section'])->orderByDesc('lecture_date')->get();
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

        return view('attendances.index', compact(
            'attendances',
            'lectures',
            'courses',
            'sections',
            'instructors',
            'studentView'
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
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data) {
                // Lecture updates and deletions use the same lock as attendance recording.
                $lecture = Lecture::lockForUpdate()->find($data['lecture_id']);
                if (!$lecture) {
                    throw ValidationException::withMessages(['lecture_id' => 'The selected lecture no longer exists.']);
                }

                if (!$lecture->hasEnrolledStudent($data['student_id'])) {
                    throw ValidationException::withMessages([
                        'student_id' => 'This student was not enrolled in the lecture section on the lecture date.',
                    ]);
                }

                Attendance::create($data);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'student_id' => 'Attendance has already been recorded for this student and lecture.',
            ]);
        }

        return redirect()->route('attendances.index')
            ->with('success', 'Attendance recorded successfully.');
    }

    // Display one attendance record
    public function show(Request $request, int $id)
    {
        $studentId = $request->attributes->get('module4_student_id');
        $studentView = $studentId !== null;
        $query = Attendance::with(['lecture', 'student']);

        if ($studentView) {
            $query->where('student_id', $studentId)
                ->whereHas('lecture', fn ($lecture) => $lecture->forStudent($studentId));
        }

        $attendance = $query->findOrFail($id);

        return view('attendances.show', compact('attendance', 'studentView'));
    }

    // Show the edit attendance form
    public function edit(int $id)
    {
        $attendance = Attendance::with([
            'lecture',
            'student',
        ])->findOrFail($id);

        abort_unless($attendance->canBeEdited(), 403, 'Attendance can only be edited within 24 hours of recording.');

        return view('attendances.edit', compact('attendance'));
    }

    // Update attendance
    public function update(UpdateAttendanceRequest $request, Attendance $attendance)
    {
        $data = $request->validated();
        $attendance->update($data);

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

        if (!$attendance->lecture) {
            return redirect()->route('attendances.trash')
                ->with('error', 'Restore the lecture before restoring its attendance.');
        }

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

            $lectureDate = $selectedLecture->lecture_date->toDateString();
            $totalStudents = DB::table('student_section')
                ->where('section_id', $selectedLecture->section_id)
                ->where('registration_date', '<=', $lectureDate)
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
                ->where('student_section.registration_date', '<=', $lectureDate)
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
                ->join('student_section', function ($join) use ($selectedLecture, $lectureDate) {
                    $join->on(
                        'attendances.student_id',
                        '=',
                        'student_section.student_id'
                    )
                        ->where(
                            'student_section.section_id',
                            $selectedLecture->section_id
                        )
                        ->where('student_section.registration_date', '<=', $lectureDate);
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
