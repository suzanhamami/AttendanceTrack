<?php

namespace Tests\Feature;

use Tests\TestCase;


class Homework1PersistenceTest extends TestCase
{
    public function test_lecture_crud_changes_are_saved_in_session(): void
    {
        // Initially, there are 5 fake lectures.
        $this->getJson('/hw1/lectures')
            ->assertOk()
            ->assertJsonCount(5);

        // CREATE: Add a sixth lecture.
        $this->postJson('/hw1/lectures', [
            'title' => 'New PHP Lecture',
            'lecture_date' => '2026-11-06',
            'section_id' => 2,
        ])->assertCreated()
          ->assertJsonPath('id', 6);

        // Check that the created lecture still exists.
        $this->getJson('/hw1/lectures/6')
            ->assertOk()
            ->assertJsonPath('title', 'New PHP Lecture');

        // UPDATE: Change lecture 1.
        $this->putJson('/hw1/lectures/1', [
            'title' => 'Updated PHP Lecture',
            'lecture_date' => '2026-11-06',
            'section_id' => 3,
        ])->assertOk();

        // Check that the update was saved.
        $this->getJson('/hw1/lectures/1')
            ->assertJsonPath('title', 'Updated PHP Lecture')
            ->assertJsonPath('section_id', 3);

        // DELETE: Remove lecture 1.
        $this->deleteJson('/hw1/lectures/1')
            ->assertOk();

        // The deleted lecture must no longer exist.
        $this->getJson('/hw1/lectures/1')
            ->assertNotFound();

        // 5 original + 1 created - 1 deleted = 5.
        $this->getJson('/hw1/lectures')
            ->assertJsonCount(5);
    }

    public function test_attendance_crud_changes_are_saved_in_session(): void
    {
        // Initially, there are 5 fake attendance records.
        $this->getJson('/hw1/attendances')
            ->assertOk()
            ->assertJsonCount(5);

        // CREATE: Record attendance for a new student.
        $this->postJson('/hw1/attendances', [
            'lecture_id' => 4,
            'student_id' => 6,
            'status' => 'present',
        ])->assertCreated()
          ->assertJsonPath('id', 6);

        // Check that the new attendance still exists.
        $this->getJson('/hw1/attendances/6')
            ->assertOk()
            ->assertJsonPath('status', 'present');

        // UPDATE: Change attendance 1 to absent.
        $this->putJson('/hw1/attendances/1', [
            'status' => 'absent',
        ])->assertOk();

        // Check that the update was saved.
        $this->getJson('/hw1/attendances/1')
            ->assertOk()
            ->assertJsonPath('status', 'absent');

        // DELETE: Remove attendance 1.
        $this->deleteJson('/hw1/attendances/1')
            ->assertOk();

        // The deleted attendance must no longer exist.
        $this->getJson('/hw1/attendances/1')
            ->assertNotFound();

        // Five records should remain.
        $this->getJson('/hw1/attendances')
            ->assertJsonCount(5);
    }

    public function test_invalid_data_and_duplicates_are_rejected(): void
    {
        // Invalid lecture title.
        $this->postJson('/hw1/lectures', [
            'title' => '',
            'lecture_date' => '2026-11-06',
            'section_id' => 1,
        ])->assertUnprocessable();

        // Invalid attendance status.
        $this->postJson('/hw1/attendances', [
            'lecture_id' => 4,
            'student_id' => 6,
            'status' => 'unknown',
        ])->assertUnprocessable();

        // Student 1 is already recorded for lecture 1.
        $this->postJson('/hw1/attendances', [
            'lecture_id' => 1,
            'student_id' => 1,
            'status' => 'present',
        ])->assertStatus(409);
    }
}
