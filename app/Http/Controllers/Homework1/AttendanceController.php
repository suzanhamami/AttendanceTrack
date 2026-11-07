<?php

namespace App\Http\Controllers\Homework1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    private function getAttendances(Request $request)
    {
        if (!$request->session()->has('hw1_attendances')) {
            $request->session()->put('hw1_attendances', [
                ['id' => 1, 'lecture_id' => 1, 'student_id' => 1, 'status' => 'present'],
                ['id' => 2, 'lecture_id' => 1, 'student_id' => 2, 'status' => 'absent'],
                ['id' => 3, 'lecture_id' => 2, 'student_id' => 3, 'status' => 'late'],
                ['id' => 4, 'lecture_id' => 2, 'student_id' => 4, 'status' => 'excused'],
                ['id' => 5, 'lecture_id' => 3, 'student_id' => 5, 'status' => 'present'],
            ]);
        }

        return $request->session()->get('hw1_attendances');
    }

    public function index(Request $request)
    {
        return response()->json($this->getAttendances($request));
    }

    public function show(Request $request, $id)
    {
        foreach ($this->getAttendances($request) as $attendance) {
            if ($attendance['id'] == $id) {
                return response()->json($attendance);
            }
        }

        return response()->json([
            'error' => 'Attendance record not found'
        ], 404);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lecture_id' => 'required|integer|min:1',
            'student_id' => 'required|integer|min:1',
            'status' => 'required|in:present,absent,late,excused',
        ]);

        $attendances = $this->getAttendances($request);

        foreach ($attendances as $attendance) {
            if (
                $attendance['lecture_id'] == $data['lecture_id'] &&
                $attendance['student_id'] == $data['student_id']
            ) {
                return response()->json([
                    'error' => 'Attendance already recorded for this student and lecture'
                ], 409);
            }
        }

        $newAttendance = [
            'id' => empty($attendances) ? 1 : max(array_column($attendances, 'id')) + 1,
            'lecture_id' => $data['lecture_id'],
            'student_id' => $data['student_id'],
            'status' => $data['status'],
        ];

        $attendances[] = $newAttendance;

        $request->session()->put('hw1_attendances', $attendances);

        return response()->json($newAttendance, 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|in:present,absent,late,excused',
        ]);

        $attendances = $this->getAttendances($request);

        foreach ($attendances as $index => $attendance) {
            if ($attendance['id'] == $id) {
                $attendances[$index]['status'] = $data['status'];

                $request->session()->put('hw1_attendances', $attendances);

                return response()->json($attendances[$index]);
            }
        }

        return response()->json([
            'error' => 'Attendance record not found'
        ], 404);
    }

    public function destroy(Request $request, $id)
    {
        $attendances = $this->getAttendances($request);

        foreach ($attendances as $index => $attendance) {
            if ($attendance['id'] == $id) {
                unset($attendances[$index]);

                $request->session()->put(
                    'hw1_attendances',
                    array_values($attendances)
                );

                return response()->json([
                    'message' => 'Attendance record deleted successfully'
                ]);
            }
        }

        return response()->json([
            'error' => 'Attendance record not found'
        ], 404);
    }
}
