<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Role;
use App\Models\Department;
use App\Models\Semester;
use App\Models\User;
use App\Models\Course;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Unified Roles (4 roles)
        $adminRole = Role::firstOrCreate(
            ['role_name' => 'admin'],
            ['description' => 'System Administrator (Full Access)']
        );

        $managerRole = Role::firstOrCreate(
            ['role_name' => 'manager'],
            ['description' => 'Department Block Manager']
        );

        $employeeRole = Role::firstOrCreate(
            ['role_name' => 'employee'],
            ['description' => 'Department Block Staff']
        );

        $studentRole = Role::firstOrCreate(
            ['role_name' => 'student'],
            ['description' => 'Student (Read-Only)']
        );

        // 2. Five Fixed System Blocks (departments table)
        $blocks = [
            1 => 'Users & Roles',
            2 => 'Courses & Subjects',
            3 => 'Students & Sections',
            4 => 'Lectures & Attendance',
            5 => 'Exams & Grades',
        ];

        foreach ($blocks as $id => $name) {
            Department::updateOrCreate(
                ['department_id' => $id],
                ['department_name' => $name]
            );
        }

        // Move any existing courses to Block 2 (Courses & Subjects)
        Course::withTrashed()->update(['department_id' => 2]);

        // 3. Semesters
        $sem1 = Semester::firstOrCreate(
            ['semester_name' => 'Fall Semester 2026'],
            ['start_date' => '2026-09-15', 'end_date' => '2027-01-20']
        );

        Semester::firstOrCreate(
            ['semester_name' => 'Spring Semester 2027'],
            ['start_date' => '2027-02-10', 'end_date' => '2027-06-15']
        );

        // 4. Test Users (Password for all: 12345678)
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'full_name'     => 'System Administrator',
                'email'         => 'admin@attendance.edu',
                'password'      => Hash::make('12345678'),
                'phone'         => '0911111111',
                'birth_date'    => '1985-01-15',
                'role_id'       => $adminRole->role_id,
                'department_id' => 1,
                'status'        => 'active',
            ]
        );

        User::updateOrCreate(
            ['username' => 'manager'],
            [
                'full_name'     => 'Courses Block Manager',
                'email'         => 'manager@attendance.edu',
                'password'      => Hash::make('12345678'),
                'phone'         => '0922222222',
                'birth_date'    => '1988-03-20',
                'role_id'       => $managerRole->role_id,
                'department_id' => 2,
                'status'        => 'active',
            ]
        );

        User::updateOrCreate(
            ['username' => 'employee'],
            [
                'full_name'     => 'Courses Block Employee',
                'email'         => 'employee@attendance.edu',
                'password'      => Hash::make('12345678'),
                'phone'         => '0933333333',
                'birth_date'    => '1994-06-10',
                'role_id'       => $employeeRole->role_id,
                'department_id' => 2,
                'status'        => 'active',
            ]
        );

        User::updateOrCreate(
            ['username' => 'student'],
            [
                'full_name'     => 'Test Student',
                'email'         => 'student@attendance.edu',
                'password'      => Hash::make('12345678'),
                'phone'         => '0944444444',
                'birth_date'    => '2004-05-12',
                'role_id'       => $studentRole->role_id,
                'department_id' => 3,
                'status'        => 'active',
            ]
        );

        User::updateOrCreate(
            ['username' => 'manager_m3'],
            [
                'full_name'     => 'Students Block Manager',
                'email'         => 'manager.m3@attendance.edu',
                'password'      => Hash::make('12345678'),
                'phone'         => '0955555555',
                'birth_date'    => '1990-09-01',
                'role_id'       => $managerRole->role_id,
                'department_id' => 3,
                'status'        => 'active',
            ]
        );

        $instructor = User::updateOrCreate(
            ['username' => 'abdo_khoury'],
            [
                'full_name'     => 'Dr. Abdo Khoury',
                'email'         => 'abdo.khoury@attendance.edu',
                'password'      => Hash::make('12345678'),
                'phone'         => '0966666666',
                'birth_date'    => '1980-04-10',
                'role_id'       => $employeeRole->role_id,
                'department_id' => 4,
                'status'        => 'active',
            ]
        );

        // 5. Ensure at least one sample course exists
        Course::firstOrCreate(
            ['course_code' => 'WP202'],
            [
                'course_name'   => 'Web Programming 2',
                'credit_hours'  => 3,
                'department_id' => 2,
                'instructor_id' => $instructor->user_id,
                'semester_id'   => $sem1->semester_id,
                'academic_year' => '2026-2027',
                'description'   => 'Laravel, Eloquent ORM, Sessions, Validation, and Ajax.',
                'status'        => 'active',
            ]
        );
    }
}