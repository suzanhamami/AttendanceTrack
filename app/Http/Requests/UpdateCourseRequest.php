<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role authorization is handled by CheckRole middleware
    }

    public function rules(): array
    {
        $courseId = $this->route('course')->course_id;

        return [
            'course_name'   => 'required|string|min:3|max:100|unique:courses,course_name,' . $courseId . ',course_id',
            'course_code'   => 'required|string|max:20|unique:courses,course_code,' . $courseId . ',course_id',
            'credit_hours'  => 'required|integer|min:1|max:6',
            'department_id' => 'required|exists:departments,department_id',
            'instructor_id' => 'required|exists:users,user_id',
            'semester_id'   => 'required|exists:semesters,semester_id',
            'academic_year' => 'required|string|max:20',
            'description'   => 'nullable|string|max:500',
            'prerequisite_id' => 'nullable|exists:courses,course_id'
        ];
    }

    public function messages(): array
    {
        return [
            'course_name.required'  => 'The course name is required.',
            'course_name.unique'    => 'This course name already exists.',
            'course_code.required'  => 'The course code is required.',
            'course_code.unique'    => 'This course code is already registered.',
            'credit_hours.required' => 'Credit hours are required.',
            'credit_hours.integer'  => 'Credit hours must be an integer.',
            'credit_hours.min'      => 'Credit hours must be between 1 and 6.',
            'credit_hours.max'      => 'Credit hours must be between 1 and 6.',
            'department_id.exists'  => 'The selected department does not exist.',
            'instructor_id.exists'  => 'The selected instructor does not exist.',
            'semester_id.exists'    => 'The selected semester does not exist.',
        ];
    }
}