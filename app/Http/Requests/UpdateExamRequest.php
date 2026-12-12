<?php

// Block 5 - Exam and Grades Management | Student name / number: ________

namespace App\Http\Requests;

use App\Models\Exam;
use Illuminate\Contracts\Validation\Validator;

/**
 * Form Request (chapter 6): validation for EDITING an exam.
 * It inherits every rule and message of StoreExamRequest, then adds the rules that only make sense
 * for an exam that already exists and may already have grades.
 *
 * Created with: php artisan make:request UpdateExamRequest
 * Used in:      ExamController@update(UpdateExamRequest $request, Exam $exam)
 */
class UpdateExamRequest extends StoreExamRequest
{
    public function withValidator(Validator $validator): void
    {
        // Keep the "section belongs to the course" rule of StoreExamRequest.
        parent::withValidator($validator);

        $validator->after(function (Validator $v) {
            /** @var Exam $exam  the exam being edited (route /exams/{exam}) */
            $exam = $this->route('exam');

            if (! $exam instanceof Exam || ! $exam->grades()->exists()) {
                return;
            }

            // 1. With grades recorded, the exam cannot move to another section / course.
            if ((int) $this->input('section_id') !== (int) $exam->section_id
                || (int) $this->input('course_id') !== (int) $exam->course_id) {
                $v->errors()->add('section_id', 'The section / course cannot be changed because grades are already recorded for this exam.');
            }

            // 2. The maximum grade cannot drop below a grade that is already recorded.
            $highest = (float) $exam->grades()->max('grade');

            if (! $v->errors()->has('max_grade') && is_numeric($this->input('max_grade'))
                && (float) $this->input('max_grade') < $highest) {
                $v->errors()->add('max_grade', "The maximum grade cannot be lower than the highest recorded grade ($highest).");
            }
        });
    }
}
