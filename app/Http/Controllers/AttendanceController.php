<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Lecture;
use App\Models\Student;


class AttendanceController extends Controller
{
    // Display all attendance records from MySQL
    public function index()
    {
        $attendances = Attendance::with([
            'lecture',
            'student'
        ])->orderBy('id', 'desc')->get();

        return view('attendances.index', compact('attendances'));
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

// Save a new attendance record in MySQL
public function store(StoreAttendanceRequest $request)
{
    $data = $request->validated();

    $data['recorded_at'] = now();

    Attendance::create($data);

    return redirect()
        ->route('attendances.index')
        ->with('success', 'Attendance recorded successfully.');
}
    
    // Display one attendance record
    public function show($id)
    {
        $attendance = Attendance::with([
            'lecture',
            'student',
        ])->findOrFail($id);

        return view('attendances.show', compact('attendance'));
    }

    // Show the edit attendance form
    public function edit($id)
    {
        $attendance = Attendance::with([
            'lecture',
            'student',
        ])->findOrFail($id);


        return view('attendances.edit', compact('attendance'));
    }

    // Update attendance in MySQL
public function update(UpdateAttendanceRequest $request, $id)
{
    $attendance = Attendance::findOrFail($id);

    $data = $request->validated();

    $attendance->update($data);

    return redirect()
        ->route('attendances.index')
        ->with('success', 'Attendance updated successfully.');
}

    // Delete an attendance record
    // Manager-only permission will be enforced in routes
    public function destroy($id)
    {
        $attendance = Attendance::findOrFail($id);

        $attendance->delete();

        return redirect()
            ->route('attendances.index')
            ->with('success', 'Attendance deleted successfully.');
    }

}
    

// ===== HOMEWORK 1 - ORIGINAL FAKE DATA CRUD =====
// <?php
//
// namespace App\Http\Controllers\Homework1;
//
// use App\Http\Controllers\Controller;
// use Illuminate\Http\Request;
//
// class AttendanceController extends Controller
// {
//     private function getAttendances(Request $request)
//     {
//         if (!$request->session()->has('hw1_attendances')) {
//             $request->session()->put('hw1_attendances', [
//                 ['id' => 1, 'lecture_id' => 1, 'student_id' => 1, 'status' => 'present'],
//                 ['id' => 2, 'lecture_id' => 1, 'student_id' => 2, 'status' => 'absent'],
//                 ['id' => 3, 'lecture_id' => 2, 'student_id' => 3, 'status' => 'late'],
//                 ['id' => 4, 'lecture_id' => 2, 'student_id' => 4, 'status' => 'excused'],
//                 ['id' => 5, 'lecture_id' => 3, 'student_id' => 5, 'status' => 'present'],
//             ]);
//         }
//
//         return $request->session()->get('hw1_attendances');
//     }
//
//     public function index(Request $request)
//     {
//         return response()->json($this->getAttendances($request));
//     }
//
//     public function show(Request $request, $id)
//     {
//         foreach ($this->getAttendances($request) as $attendance) {
//             if ($attendance['id'] == $id) {
//                 return response()->json($attendance);
//             }
//         }
//
//         return response()->json([
//             'error' => 'Attendance record not found'
//         ], 404);
//     }
//
//     public function store(Request $request)
//     {
//         $data = $request->validate([
//             'lecture_id' => 'required|integer|min:1',
//             'student_id' => 'required|integer|min:1',
//             'status' => 'required|in:present,absent,late,excused',
//         ]);
//
//         $attendances = $this->getAttendances($request);
//
//         foreach ($attendances as $attendance) {
//             if (
//                 $attendance['lecture_id'] == $data['lecture_id'] &&
//                 $attendance['student_id'] == $data['student_id']
//             ) {
//                 return response()->json([
//                     'error' => 'Attendance already recorded for this student and lecture'
//                 ], 409);
//             }
//         }
//
//         $newAttendance = [
//             'id' => empty($attendances) ? 1 : max(array_column($attendances, 'id')) + 1,
//             'lecture_id' => $data['lecture_id'],
//             'student_id' => $data['student_id'],
//             'status' => $data['status'],
//         ];
//
//         $attendances[] = $newAttendance;
//
//         $request->session()->put('hw1_attendances', $attendances);
//
//         return response()->json($newAttendance, 201);
//     }
//
//     public function update(Request $request, $id)
//     {
//         $data = $request->validate([
//             'status' => 'required|in:present,absent,late,excused',
//         ]);
//
//         $attendances = $this->getAttendances($request);
//
//         foreach ($attendances as $index => $attendance) {
//             if ($attendance['id'] == $id) {
//                 $attendances[$index]['status'] = $data['status'];
//
//                 $request->session()->put('hw1_attendances', $attendances);
//
//                 return response()->json($attendances[$index]);
//             }
//         }
//
//         return response()->json([
//             'error' => 'Attendance record not found'
//         ], 404);
//     }
//
//     public function destroy(Request $request, $id)
//     {
//         $attendances = $this->getAttendances($request);
//
//         foreach ($attendances as $index => $attendance) {
//             if ($attendance['id'] == $id) {
//                 unset($attendances[$index]);
//
//                 $request->session()->put(
//                     'hw1_attendances',
//                     array_values($attendances)
//                 );
//
//                 return response()->json([
//                     'message' => 'Attendance record deleted successfully'
//                 ]);
//             }
//         }
//
//         return response()->json([
//             'error' => 'Attendance record not found'
//         ], 404);
//     }
// }
//
// ===== END HOMEWORK 1 =====
