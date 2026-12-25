<?php

namespace App\Http\Requests;


use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLectureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|between:3,200',
            'lecture_date' => 'required|date',
            'lecture_time' => 'required|date_format:H:i',
            'duration' => 'required|integer|min:1',

            'section_id' => [
                'required',
                Rule::exists('sections', 'section_id'),
            ],

            'course_id' => [
                'required',
                Rule::exists('courses', 'course_id'),
            ],

            'instructor_id' => [
                'required',
                Rule::exists('users', 'user_id'),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $section = Section::find($this->input('section_id'));

            if (!$section) {
                return;
            }

            if ((int) $section->course_id !== (int) $this->input('course_id')) {
                $validator->errors()->add(
                    'course_id',
                    'The course must match the selected section.'
                );
            }

            if ((int) $section->instructor_id !== (int) $this->input('instructor_id')) {
                $validator->errors()->add(
                    'instructor_id',
                    'The instructor must match the selected section.'
                );
            }
        });
    }
}
