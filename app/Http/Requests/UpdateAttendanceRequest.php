<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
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
            'status.required' => 'Please select an attendance status.',
            'status.in' => 'The selected attendance status is invalid.',
            'notes.string' => 'Notes must be text.',
            'notes.max' => 'Notes cannot exceed 255 characters.',
        ];
    }
}
