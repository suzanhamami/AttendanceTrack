<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index()
{
    $attendances = [
        ['id' => 1, 'lecture_id' => 1, 'student_id' => 1, 'status' => 'present'],
        ['id' => 2, 'lecture_id' => 1, 'student_id' => 2, 'status' => 'absent'],
        ['id' => 3, 'lecture_id' => 2, 'student_id' => 3, 'status' => 'late'],
        ['id' => 4, 'lecture_id' => 2, 'student_id' => 4, 'status' => 'excused'],
        ['id' => 5, 'lecture_id' => 3, 'student_id' => 5, 'status' => 'present'],
    ];

    return $attendances;
}
public function show($id)
{
    $attendances = $this->index();

    foreach ($attendances as $attendance) {
        if ($attendance['id'] == $id) {
            return $attendance;
        }
    }

    return ['error' => 'Attendance record not found'];
}

public function store(Request $request)
{
    $attendances = $this->index();

    $newAttendance = [
        'id' => count($attendances) + 1,
        'lecture_id' => $request->input('lecture_id'),
        'student_id' => $request->input('student_id'),
        'status' => $request->input('status')
    ];

    $attendances[] = $newAttendance;

    return $newAttendance;
}
public function update(Request $request, $id)
{
    $attendances = $this->index();

    foreach ($attendances as $index => $attendance) {

        if ($attendance['id'] == $id) {

            $attendances[$index]['status'] = $request->input('status');

            return $attendances[$index];
        }
    }

    return ['error' => 'Attendance record not found'];
}
  public function destroy($id)
{
    $attendances = $this->index();

    foreach ($attendances as $index => $attendance) {

        if ($attendance['id'] == $id) {

            unset($attendances[$index]);

            return ['message' => 'Attendance record deleted successfully'];
        }
    }

    return ['error' => 'Attendance record not found'];
}
}
