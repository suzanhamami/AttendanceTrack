<?php

namespace App\Http\Requests;

use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLectureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|between:3,200',
            'lecture_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'lecture_time' => 'required|date_format:H:i',
            'duration' => 'required|integer|min:1|max:4294967295',

            'section_id' => [
                'required',
                'integer',
                Rule::exists('sections', 'section_id'),
            ],

            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'course_id'),
            ],

            'instructor_id' => [
                'required',
                'integer',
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

            $section = Section::with('course')->find($this->integer('section_id'));

            if (!$section) {
                $validator->errors()->add('section_id', 'The selected section no longer exists.');
                return;
            }

            $courseMatchesSection = (int) $section->course_id === $this->integer('course_id');
            $instructorId = $this->integer('instructor_id');

            if (!$courseMatchesSection) {
                $validator->errors()->add(
                    'course_id',
                    'The course must match the selected section.'
                );
            }

            if ((int) $section->instructor_id !== $instructorId) {
                $validator->errors()->add(
                    'instructor_id',
                    'The instructor must match the selected section.'
                );
            } elseif ($courseMatchesSection && (int) $section->course?->instructor_id !== $instructorId) {
                $validator->errors()->add(
                    'instructor_id',
                    'The instructor must be responsible for the selected course.'
                );
            }
        });
    }
}
