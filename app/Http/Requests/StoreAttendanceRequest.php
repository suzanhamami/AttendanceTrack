<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use App\Models\Lecture;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\Support\Facades\DB;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lecture_id' => [
                'required',
                Rule::exists('lectures', 'id'),
            ],

            'student_id' => [
                'required',
                Rule::exists('students', 'student_id'),
            ],

            'status' => [
                'required',
                Rule::in(['present', 'absent', 'late', 'excused']),
            ],

            'notes' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'lecture_id.required' => 'Please select a lecture.',
            'lecture_id.exists' => 'The selected lecture does not exist.',

            'student_id.required' => 'Please select a student.',
            'student_id.exists' => 'The selected student does not exist.',

            'status.required' => 'Please select an attendance status.',
            'status.in' => 'The selected attendance status is invalid.',

            'notes.string' => 'Notes must be text.',
            'notes.max' => 'Notes cannot exceed 255 characters.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $lecture = Lecture::find($this->input('lecture_id'));

            if (!$lecture) {
                return;
            }

            // Check student enrollment in the lecture section
            $enrolled = DB::table('student_section')
                ->where('student_id', $this->input('student_id'))
                ->where('section_id', $lecture->section_id)
                ->exists();

            if (!$enrolled) {
                $validator->errors()->add(
                    'student_id',
                    'This student is not enrolled in the lecture section.'
                );

                return;
            }

            // Prevent duplicate attendance records
            $exists = Attendance::where(
                'lecture_id',
                $this->input('lecture_id')
            )
                ->where('student_id', $this->input('student_id'))
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'student_id',
                    'Attendance has already been recorded for this student and lecture.'
                );
            }
        });
    }
}
