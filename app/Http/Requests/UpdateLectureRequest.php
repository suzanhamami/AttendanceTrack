<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class UpdateLectureRequest extends StoreLectureRequest
{
    public function withValidator(Validator $validator): void
    {
        $lecture = $this->route('lecture');

        // A section can be reassigned after the lecture. Keep the saved assignment for metadata edits.
        if ($this->integer('section_id') === (int) $lecture->section_id
            && $this->integer('course_id') === (int) $lecture->course_id
            && $this->integer('instructor_id') === (int) $lecture->instructor_id) {
            return;
        }

        parent::withValidator($validator);
    }
}
