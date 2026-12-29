<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('attendance')->canBeEdited();
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in(Attendance::STATUSES),
            ],

            'notes' => [
                // Preserve an unchanged note from before the length rule was tightened.
                Rule::excludeIf($this->input('notes') === $this->route('attendance')->notes),
                'nullable',
                'string',
                'max:254',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Please select an attendance status.',
            'status.in' => 'The selected attendance status is invalid.',
            'notes.string' => 'Notes must be text.',
            'notes.max' => 'Notes must be shorter than 255 characters.',
        ];
    }
}
