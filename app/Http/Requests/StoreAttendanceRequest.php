<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use App\Models\Lecture;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
                'integer',
                Rule::exists('lectures', 'id')->withoutTrashed(),
            ],

            'student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'student_id'),
            ],

            'status' => [
                'required',
                Rule::in(Attendance::STATUSES),
            ],

            'notes' => 'nullable|string|max:254',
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
            'notes.max' => 'Notes must be shorter than 255 characters.',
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
                $validator->errors()->add('lecture_id', 'The selected lecture no longer exists.');
                return;
            }

            // Check student enrollment in the lecture section
            if (!$lecture->hasEnrolledStudent($this->integer('student_id'))) {
                $validator->errors()->add(
                    'student_id',
                    'This student was not enrolled in the lecture section on the lecture date.'
                );

                return;
            }

            // Prevent duplicate attendance records
            $existingAttendance = Attendance::withTrashed()
                ->where('lecture_id', $lecture->id)
                ->where('student_id', $this->input('student_id'))
                ->first();

            if ($existingAttendance) {
                $validator->errors()->add('student_id', $existingAttendance->trashed()
                    ? 'Attendance for this student and lecture is in Deleted Records.'
                    : 'Attendance has already been recorded for this student and lecture.');
            }
        });
    }
}
