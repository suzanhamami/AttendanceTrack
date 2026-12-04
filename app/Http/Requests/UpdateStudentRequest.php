<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $student = $this->route('student');
        $studentId = $student?->student_id ?? $student;

        return [
            'full_name'     => 'required|string|min:3|max:100',
            'university_id' => 'required|string|unique:students,university_id,' . $studentId . ',student_id',
            'national_id'   => 'required|string|digits:11|unique:students,national_id,' . $studentId . ',student_id',
            'birth_date'    => 'required|date|before_or_equal:' . now()->subYears(17)->format('Y-m-d'),
            'phone'         => 'required|string|max:15',
            'email'         => 'nullable|email|max:100|unique:students,email,' . $studentId . ',student_id',
            'department_id' => 'required|exists:departments,department_id',
            'academic_year' => 'required|in:1,2,3,4',
            'photo'         => 'nullable|image|mimes:jpeg,png|max:2048', 
            'status'        => 'required|in:active,suspended,graduated',
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required'     => 'The student full name is required.',
            'full_name.string'       => 'The student full name must be valid text.',
            'full_name.min'          => 'The student full name must be at least 3 characters.',
            'full_name.max'          => 'The student full name may not exceed 100 characters.',

            'university_id.required' => 'The university ID is required.',
            'university_id.string'   => 'The university ID must be valid text.',
            'university_id.unique'   => 'This university ID is already registered.',

            'national_id.required'   => 'The national ID is required.',
            'national_id.string'     => 'The national ID must be valid text.',
            'national_id.digits'     => 'The national ID must be exactly 11 digits.',
            'national_id.unique'     => 'This national ID is already registered.',

            'birth_date.required'         => 'The birth date is required.',
            'birth_date.date'             => 'Please enter a valid birth date.',
            'birth_date.before_or_equal'  => 'The student must be at least 17 years old.',

            'phone.required'         => 'The phone number is required.',
            'phone.string'           => 'The phone number must be valid text.',
            'phone.max'              => 'The phone number may not exceed 15 characters.',

            'email.email'            => 'Please enter a valid email address.',
            'email.max'              => 'The email address may not exceed 100 characters.',
            'email.unique'           => 'This email address is already registered.',

            'department_id.required' => 'Please select a department.',
            'department_id.exists'   => 'The selected department does not exist.',

            'academic_year.required' => 'Please select an academic year.',
            'academic_year.in'       => 'The academic year must be 1, 2, 3, or 4.',

            'photo.image'            => 'The uploaded file must be an image.',
            'photo.mimes'            => 'The photo must be a JPEG or PNG file.',
            'photo.max'              => 'The photo size must not be greater than 2 MB.',

            'status.required'        => 'Please select a student status.',
            'status.in'              => 'The status must be active, suspended, or graduated.',
        ];
    }
}
