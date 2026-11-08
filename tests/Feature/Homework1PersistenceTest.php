<?php

namespace Tests\Feature;

use Tests\TestCase;


class Homework1PersistenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Start each test as a Homework 1 manager
        $this->withSession([
            'hw1_role' => 'manager',
            'hw1_username' => 'manager',
        ]);
    }

    public function test_lecture_crud_changes_are_saved_in_session(): void
    {
        // Initially, there are 5 fake lectures.
        $this->getJson('/hw1/lectures')
            ->assertOk()
            ->assertJsonCount(5);

        // CREATE a sixth lecture.
        $this->postJson('/hw1/lectures', [
            'title' => 'New PHP Lecture',
            'lecture_date' => '2026-11-06',
            'section_id' => 2,
        ])->assertCreated()
          ->assertJsonPath('id', 6);

        // Verify the new lecture exists.
        $this->getJson('/hw1/lectures/6')
            ->assertOk()
            ->assertJsonPath('title', 'New PHP Lecture');

        // UPDATE lecture 1.
        $this->putJson('/hw1/lectures/1', [
            'title' => 'Updated PHP Lecture',
            'lecture_date' => '2026-11-06',
            'section_id' => 3,
        ])->assertOk();

        // Verify the update was saved.
        $this->getJson('/hw1/lectures/1')
            ->assertOk()
            ->assertJsonPath('title', 'Updated PHP Lecture')
            ->assertJsonPath('section_id', 3);

        // DELETE lecture 1.
        $this->deleteJson('/hw1/lectures/1')
            ->assertOk();

        // Verify it no longer exists.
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

        // CREATE attendance record 6.
        $this->postJson('/hw1/attendances', [
            'lecture_id' => 4,
            'student_id' => 6,
            'status' => 'present',
        ])->assertCreated()
          ->assertJsonPath('id', 6);

        // Verify the new attendance exists.
        $this->getJson('/hw1/attendances/6')
            ->assertOk()
            ->assertJsonPath('status', 'present');

        // UPDATE attendance 1.
        $this->putJson('/hw1/attendances/1', [
            'status' => 'absent',
        ])->assertOk();

        // Verify the update was saved.
        $this->getJson('/hw1/attendances/1')
            ->assertOk()
            ->assertJsonPath('status', 'absent');

        // DELETE attendance 1.
        $this->deleteJson('/hw1/attendances/1')
            ->assertOk();

        // Verify it no longer exists.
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

        // Duplicate attendance must be rejected.
        $this->postJson('/hw1/attendances', [
            'lecture_id' => 1,
            'student_id' => 1,
            'status' => 'present',
        ])->assertStatus(409);
    }

    public function test_manager_can_delete_records(): void
    {
        // Manager can delete lectures.
        $this->deleteJson('/hw1/lectures/1')
            ->assertOk();

        // Manager can delete attendance.
        $this->deleteJson('/hw1/attendances/1')
            ->assertOk();
    }

    public function test_employee_cannot_delete_records(): void
    {
        // Change the logged-in role to employee.
        $this->withSession([
            'hw1_role' => 'employee',
            'hw1_username' => 'employee',
        ]);

        // Employee can view lectures.
        $this->getJson('/hw1/lectures')
            ->assertOk();

        // Employee can view attendance.
        $this->getJson('/hw1/attendances')
            ->assertOk();

        // Employee cannot delete lectures.
        $this->deleteJson('/hw1/lectures/1')
            ->assertForbidden();

        // Employee cannot delete attendance.
        $this->deleteJson('/hw1/attendances/1')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_homework1(): void
    {
        // Remove temporary login information.
        $this->withSession([
            'hw1_role' => null,
            'hw1_username' => null,
        ]);

        // Guests must be redirected to login.
        $this->get('/hw1/lectures')
            ->assertRedirect(route('login'));

        $this->get('/hw1/attendances')
            ->assertRedirect(route('login'));

        $this->delete('/hw1/lectures/1')
            ->assertRedirect(route('login'));
    }

    public function test_temporary_login_and_logout(): void
    {
        // Start as a guest.
        $this->withSession([
            'hw1_role' => null,
            'hw1_username' => null,
        ]);

        // Log in using the Homework 1 test account.
        $this->post('/login', [
            'username' => 'manager',
            'password' => '12345678',
        ])->assertRedirect('/hw1/lectures');

        // The logged-in manager can access lectures.
        $this->getJson('/hw1/lectures')
            ->assertOk();

        // Log out.
        $this->post('/logout')
            ->assertRedirect(route('login'));

        // Access must be denied after logout.
        $this->get('/hw1/lectures')
            ->assertRedirect(route('login'));
    }
}
