<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Lecture;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Module4Test extends TestCase
{
    private User $manager;

    private User $employee;

    private int $departmentId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'module4_test',
            'database.connections.module4_test' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
            ],
        ]);

        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (str_ends_with($file, '_create_sections_table.php')) {
                // The shared migration adds its capacity check through a MySQL-only ALTER TABLE.
                Schema::create('sections', function (Blueprint $table) {
                    $table->id('section_id');
                    $table->string('section_name');
                    $table->foreignId('course_id')->constrained('courses', 'course_id');
                    $table->foreignId('instructor_id')->constrained('users', 'user_id');
                    $table->foreignId('semester_id')->constrained('semesters', 'semester_id');
                    $table->integer('capacity');
                    $table->timestamp('created_at')->useCurrent();
                });
            } else {
                (require $file)->up();
            }
        }

        foreach (range(1, 3) as $block) {
            DB::table('departments')->insert(['department_name' => 'Block '.$block]);
        }
        $this->departmentId = DB::table('departments')->insertGetId(['department_name' => 'Computing Block 4']);
        DB::table('semesters')->insert([
            'semester_id' => 1, 'semester_name' => 'Term 1',
            'start_date' => today()->subMonth(), 'end_date' => today()->addMonth(),
        ]);
        $this->manager = $this->user('manager', 'Instructor One');
        $this->employee = $this->user('employee', 'Instructor Two');
    }

    public function test_absence_report_warns_only_above_twenty_five_percent(): void
    {
        $section = $this->section('A', $this->manager);
        $otherSection = $this->section('B', $this->employee);
        $boundary = $this->student('Boundary Student');
        $warning = $this->student('Warning Student');
        $empty = $this->student('Newly Enrolled');
        $noLectures = $this->student('No Eligible Lectures');
        $excluded = $this->student('Different Section');

        $this->enroll($boundary, $section);
        $this->enroll($warning, $section);
        $this->enroll($empty, $section);
        $this->enroll($noLectures, $section, today()->addDay()->toDateString());
        $this->enroll($excluded, $otherSection);

        $lectures = [];
        foreach (range(0, 4) as $day) {
            $lectures[] = Lecture::create($this->lectureData(
                $section,
                'Lecture '.$day,
                today()->subDays($day)->toDateString()
            ));
        }
        $future = Lecture::create($this->lectureData($section, 'Future', today()->addDay()->toDateString()));
        $deleted = Lecture::create($this->lectureData($section, 'Deleted', today()->subDay()->toDateString()));
        $deleted->delete();
        Lecture::create($this->lectureData($section, 'Before enrollment', today()->subMonth()->toDateString()));

        $this->attendance($lectures[0], $boundary, 'absent');
        $this->attendance($lectures[1], $boundary, 'excused');
        $this->attendance($lectures[2], $boundary, 'present');
        $this->attendance($lectures[3], $boundary, 'late');
        $this->attendance($lectures[4], $boundary, 'absent')->delete();
        $this->attendance($future, $boundary, 'absent');
        $this->attendance($lectures[0], $warning, 'absent');
        $this->attendance($lectures[1], $warning, 'absent');
        $this->attendance($lectures[2], $warning, 'present');
        $this->attendance($lectures[3], $warning, 'late');
        $this->attendance($lectures[4], $warning, 'excused');

        $response = $this->signIn($this->manager)->get(route('attendances.absence-report', ['section_id' => $section]));
        $response->assertOk()->assertSee('25.00%')->assertSee('40.00%')->assertSee('50.00%')
            ->assertDontSee('Different Section');
        $rows = [];
        foreach ($response->viewData('report') as $row) {
            $rows[$row->student_id] = $row;
        }
        $this->assertEquals([5, 4, 1, 2], [
            $rows[$boundary->student_id]->lecture_count,
            $rows[$boundary->student_id]->recorded_count,
            $rows[$boundary->student_id]->absence_count,
            $rows[$boundary->student_id]->attended_count,
        ]);
        $this->assertEquals([5, 0, 5], [
            $rows[$empty->student_id]->lecture_count,
            $rows[$empty->student_id]->recorded_count,
            $rows[$empty->student_id]->lecture_count - $rows[$empty->student_id]->recorded_count,
        ]);
        $this->assertEquals([0, 0], [
            $rows[$noLectures->student_id]->lecture_count,
            $rows[$noLectures->student_id]->recorded_count,
        ]);
        $this->assertEquals(1, $rows[$boundary->student_id]->excused_count);
        $this->assertSame(1, substr_count($response->getContent(), 'Above 25%'));
    }

    public function test_wrong_department_staff_are_blocked_and_reports_are_manager_only(): void
    {
        $otherDepartment = DB::table('departments')->insertGetId(['department_name' => 'Other Block']);
        $otherManager = $this->user('manager', 'Other Manager', $otherDepartment);
        $otherEmployee = $this->user('employee', 'Other Employee', $otherDepartment);

        $this->signIn($otherManager)->get(route('lectures.index'))->assertForbidden();
        $this->withSession(['department_id' => $this->departmentId])->get(route('lectures.index'))->assertForbidden();
        $this->get(route('lectures.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
        $this->signIn($otherEmployee)->post(route('attendances.store'), [], [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertForbidden();
        $this->get(route('attendances.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();

        $this->signIn($this->employee)->get(route('attendances.statistics'))->assertForbidden();
        $this->get(route('attendances.absence-report'))->assertForbidden();
        $this->signIn($this->manager)->get(route('attendances.statistics'))->assertOk();
        $this->get(route('attendances.absence-report'))->assertOk();
        $this->signIn($this->user('admin', 'Other Department Admin', $otherDepartment))
            ->get(route('lectures.index'))->assertOk();
    }

    public function test_ajax_and_regular_filters_share_results_and_preserve_pagination(): void
    {
        $section = $this->section('A', $this->manager);
        $otherSection = $this->section('B', $this->employee);
        $student = $this->student('Search Student');
        $this->enroll($student, $section);
        $this->enroll($student, $otherSection);

        foreach (range(1, 6) as $number) {
            $lecture = Lecture::create($this->lectureData($section, 'Database '.$number));
            $this->attendance($lecture, $student, 'absent');
        }
        $other = Lecture::create($this->lectureData($otherSection, 'Database Other Instructor'));
        $this->attendance($other, $student, 'absent', 'Other instructor record');
        Lecture::create($this->lectureData($section, 'Unrelated lecture'));
        $oldLecture = Lecture::create($this->lectureData($section, 'Older date', today()->subDay()->toDateString()));
        $this->attendance($oldLecture, $student, 'present');

        $this->signIn($this->employee);
        $courseId = DB::table('sections')->where('section_id', $section)->value('course_id');
        $filters = [
            'search' => 'Database',
            'instructor_id' => $this->manager->getKey(),
            'course_id' => $courseId,
            'section_id' => $section,
            'lecture_date' => today()->toDateString(),
            'per_page' => 5,
        ];
        $this->get(route('lectures.index', $filters))->assertOk()->assertViewIs('lectures.index')
            ->assertSee('code.jquery.com/jquery-3.7.1.min.js')->assertSee('module4-filters.js')
            ->assertSee('data-module4-reset', false)
            ->assertDontSee('Database Other Instructor');

        $this->get(route('lectures.index', ['search' => 'Database']))->assertOk()
            ->assertSee('Database Other Instructor');
        $this->get(route('lectures.index', ['course_id' => $courseId]))->assertOk()
            ->assertDontSee('Database Other Instructor');
        $this->get(route('lectures.index', ['section_id' => $section]))->assertOk()
            ->assertDontSee('Database Other Instructor');
        $this->get(route('lectures.index', ['lecture_date' => today()->toDateString()]))->assertOk()
            ->assertDontSee('Older date');
        $this->get(route('lectures.index', ['instructor_id' => $this->manager->getKey()]))->assertOk()
            ->assertDontSee('Database Other Instructor');

        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
        foreach (array_intersect_key($filters, array_flip(['course_id', 'section_id', 'lecture_date', 'instructor_id'])) as $field => $value) {
            $this->get(route('lectures.index', [$field => $value]), $ajax)
                ->assertOk()->assertViewIs('lectures.results')
                ->assertViewHas('lectures', fn ($lectures) => $lectures->total() === 8)
                ->assertSee('Unrelated lecture');
        }

        $this->get(route('lectures.index', $filters + ['page' => 2]), $ajax)
            ->assertOk()->assertViewIs('lectures.results')->assertSee('Database 1')
            ->assertDontSee('Database 2')->assertDontSee('<!DOCTYPE html>', false)
            ->assertSee('instructor_id='.$this->manager->getKey())
            ->assertSee('course_id='.$courseId)
            ->assertSee('section_id='.$section)
            ->assertSee('lecture_date='.today()->toDateString());
        $this->get(route('lectures.index', ['search' => 'no matching lecture']), $ajax)
            ->assertOk()->assertSee('No lectures found.');

        $filters['search'] = 'Search Student';
        $filters['status'] = 'absent';
        $this->get(route('attendances.index', $filters), $ajax)
            ->assertOk()->assertViewIs('attendances.results')->assertSee('Search Student')
            ->assertDontSee('Other instructor record')->assertSee('status=absent');
        $this->get(route('attendances.index', ['course_id' => $courseId]), $ajax)
            ->assertOk()->assertSee('Search Student')->assertDontSee('Other instructor record');
        $this->get(route('attendances.index', ['section_id' => $section]), $ajax)
            ->assertOk()->assertSee('Search Student')->assertDontSee('Other instructor record');
        $this->get(route('attendances.index', ['lecture_date' => today()->toDateString()]), $ajax)
            ->assertOk()->assertDontSee('Older date');
        $this->get(route('attendances.index', ['instructor_id' => $this->manager->getKey()]), $ajax)
            ->assertOk()->assertDontSee('Other instructor record');
        $this->get(route('attendances.index', $filters + ['page' => 2]), $ajax)
            ->assertOk()->assertSee('Search Student')->assertSee('status=absent')
            ->assertSee('section_id='.$section)->assertSee('course_id='.$courseId);
        $this->get(route('attendances.index', ['search' => 'no matching student']), $ajax)
            ->assertOk()->assertSee('No attendance records found.');
    }

    public function test_staff_permissions_validation_and_trash_workflows(): void
    {
        $section = $this->section('A', $this->manager);
        $student = $this->student('Enrolled Student');
        $this->enroll($student, $section);
        $lectureData = $this->lectureData($section, 'Editable Lecture');

        $this->get(route('lectures.index'))->assertRedirect(route('login'));
        $this->get('/hw1/lectures')->assertNotFound();
        $this->signIn($this->employee);
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('lectures.create'))->assertOk()->assertSee('max="'.today()->toDateString().'"', false)
            ->assertSee('lecture-form.js')->assertSee('data-course-id="'.$lectureData['course_id'].'"', false);
        $this->postJson(route('lectures.store'), array_replace($lectureData, ['lecture_date' => today()->addDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('lecture_date');
        $this->post(route('lectures.store'), $lectureData)->assertRedirect(route('lectures.index'));
        $lecture = Lecture::sole();
        $this->get(route('lectures.edit', $lecture))->assertOk();
        $this->patchJson(route('lectures.update', $lecture), array_replace($lectureData, ['lecture_date' => today()->addDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('lecture_date');
        $this->patch(route('lectures.update', $lecture), array_replace($lectureData, ['title' => 'Updated Lecture']))
            ->assertRedirect(route('lectures.index'));
        $this->get(route('lectures.show', $lecture))->assertOk()->assertSee('Updated Lecture');
        $this->delete(route('lectures.destroy', $lecture))->assertForbidden();
        $this->get(route('lectures.trash'))->assertForbidden();

        $this->get(route('attendances.create'))->assertOk();
        $this->get(route('attendances.index'))->assertOk()
            ->assertDontSee('Absence Report')->assertDontSee('Statistics');
        $attendanceData = ['lecture_id' => $lecture->id, 'student_id' => $student->student_id, 'status' => 'present'];
        $this->post(route('attendances.store'), $attendanceData)->assertRedirect(route('attendances.index'));
        $attendance = Attendance::sole();
        $this->get(route('attendances.edit', $attendance))->assertOk();
        $this->patch(route('attendances.update', $attendance), ['status' => 'late'])->assertRedirect(route('attendances.index'));
        $this->get(route('lectures.show', $lecture))->assertOk()->assertSee('Enrolled Student')->assertSee('Late');
        $this->get(route('attendances.statistics', ['lecture_id' => $lecture->id]))->assertForbidden();
        $this->get(route('attendances.absence-report'))->assertForbidden();
        $this->delete(route('attendances.destroy', $attendance))->assertForbidden();
        $this->patch(route('attendances.restore', $attendance))->assertForbidden();

        $this->signIn($this->manager)->delete(route('lectures.destroy', $lecture))->assertSessionHas('error');
        $futureEnrollment = $this->student('Future Enrolled Student');
        $this->enroll($futureEnrollment, $section, today()->addDay()->toDateString());
        $statistics = $this->get(route('attendances.statistics', ['lecture_id' => $lecture->id]));
        $statistics->assertOk()->assertSee('Enrolled Student')->assertDontSee('Future Enrolled Student');
        $this->assertSame(1, $statistics->viewData('totalStudents'));
        $this->delete(route('attendances.destroy', $attendance))->assertRedirect(route('attendances.index'));
        $this->get(route('attendances.trash'))->assertOk()->assertSee('Enrolled Student');
        $this->postJson(route('attendances.store'), $attendanceData)->assertUnprocessable()->assertJsonValidationErrors('student_id');
        $this->patch(route('attendances.restore', $attendance))->assertRedirect(route('attendances.trash'));
        $this->get(route('attendances.show', $attendance))->assertOk()->assertSee('Late');
        $this->delete(route('attendances.destroy', $attendance))->assertRedirect();
        $this->delete(route('attendances.forceDelete', $attendance))->assertRedirect(route('attendances.trash'));

        $this->signIn($this->user('admin', 'Administrator'))->get(route('lectures.index'))->assertOk()->assertSee('Deleted Records');
        $this->delete(route('lectures.destroy', $lecture))->assertRedirect(route('lectures.index'));
        $this->get(route('lectures.trash'))->assertOk()->assertSee('Updated Lecture');
        $this->postJson(route('attendances.store'), $attendanceData)->assertUnprocessable()->assertJsonValidationErrors('lecture_id');
        $this->patch(route('lectures.restore', $lecture))->assertRedirect(route('lectures.trash'));
        $this->delete(route('lectures.destroy', $lecture))->assertRedirect();
        $this->delete(route('lectures.forceDelete', $lecture))->assertRedirect(route('lectures.trash'));
        $this->assertModelMissing($lecture);
    }

    public function test_lecture_validation_requires_valid_times_and_matching_assignment(): void
    {
        $section = $this->section('A', $this->manager);
        $otherSection = $this->section('B', $this->employee);
        $data = $this->lectureData($section, 'Valid Lecture');
        $otherCourseId = DB::table('sections')->where('section_id', $otherSection)->value('course_id');

        $this->signIn($this->employee);
        $this->postJson(route('lectures.store'), array_replace($data, ['title' => 'AB']))
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson(route('lectures.store'), array_replace($data, ['title' => str_repeat('T', 201)]))
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson(route('lectures.store'), array_replace($data, ['lecture_time' => '25:60']))
            ->assertUnprocessable()->assertJsonValidationErrors('lecture_time');
        $this->postJson(route('lectures.store'), array_replace($data, ['duration' => 0]))
            ->assertUnprocessable()->assertJsonValidationErrors('duration');
        $this->postJson(route('lectures.store'), array_replace($data, ['duration' => 4294967296]))
            ->assertUnprocessable()->assertJsonValidationErrors('duration');
        $this->postJson(route('lectures.store'), array_replace($data, ['course_id' => $otherCourseId]))
            ->assertUnprocessable()->assertJsonValidationErrors('course_id');
        $this->postJson(route('lectures.store'), array_replace($data, ['instructor_id' => $this->employee->getKey()]))
            ->assertUnprocessable()->assertJsonValidationErrors('instructor_id');

        $this->post(route('lectures.store'), $data)->assertRedirect(route('lectures.index'));
        $lecture = Lecture::sole();
        $this->patchJson(route('lectures.update', $lecture), array_replace($data, ['section_id' => $otherSection]))
            ->assertUnprocessable()->assertJsonValidationErrors(['course_id', 'instructor_id']);

        DB::table('courses')->where('course_id', $otherCourseId)->update(['instructor_id' => $this->manager->getKey()]);
        $courseMismatch = $this->lectureData($otherSection, 'Mismatched Instructor');
        $this->postJson(route('lectures.store'), $courseMismatch)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['instructor_id' => 'The instructor must be responsible for the selected course.']);
        $this->patchJson(route('lectures.update', $lecture), $courseMismatch)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['instructor_id' => 'The instructor must be responsible for the selected course.']);
        $this->assertSame($section, $lecture->fresh()->section_id);
        $this->assertDatabaseCount('lectures', 1);
    }

    public function test_lecture_edits_cannot_change_attendance_history(): void
    {
        $section = $this->section('A', $this->manager);
        $otherSection = $this->section('B', $this->employee);
        $student = $this->student('Enrolled Student');
        $this->enroll($student, $section);
        $data = $this->lectureData($section, 'Original Lecture');
        $lecture = Lecture::create($data);
        $attendance = $this->attendance($lecture, $student, 'absent');

        $this->signIn($this->manager);
        $this->get(route('lectures.edit', $lecture))->assertOk()->assertSee('Attendance has been recorded.');
        $this->patchJson(route('lectures.update', $lecture), $this->lectureData($otherSection, 'Moved Lecture'))
            ->assertUnprocessable()->assertJsonValidationErrors('section_id');

        $attendance->delete();
        $this->patchJson(route('lectures.update', $lecture), array_replace($data, [
            'lecture_date' => today()->subDay()->toDateString(),
        ]))->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->delete(route('lectures.destroy', $lecture))->assertSessionHas('error');
        $this->assertSame($section, $lecture->fresh()->section_id);
        $this->assertSame(today()->toDateString(), $lecture->fresh()->lecture_date->toDateString());

        DB::table('sections')->where('section_id', $section)->update(['instructor_id' => $this->employee->getKey()]);
        $this->patch(route('lectures.update', $lecture), array_replace($data, ['title' => 'Corrected Title']))
            ->assertRedirect(route('lectures.index'));
        $this->assertSame('Corrected Title', $lecture->fresh()->title);
        $this->assertSame($this->manager->getKey(), $lecture->fresh()->instructor_id);
    }

    public function test_attendance_edit_window_uses_original_recording_time_for_all_staff(): void
    {
        $section = $this->section('A', $this->manager);
        $student = $this->student('Window Student');
        $this->enroll($student, $section);
        $lecture = Lecture::create($this->lectureData($section, 'Window Lecture'));
        $attendance = $this->attendance($lecture, $student, 'present');
        $now = Carbon::parse(now()->toDateTimeString());
        $recordedAt = Carbon::parse($now->copy()->subHours(24)->addSecond()->toDateTimeString());
        DB::table('attendances')->where('id', $attendance->id)
            ->update(['recorded_at' => $recordedAt->toDateTimeString()]);

        try {
            Carbon::setTestNow($now);
            $this->signIn($this->employee);
            $this->get(route('attendances.edit', $attendance))->assertOk();
            $this->patch(route('attendances.update', $attendance), [
                'status' => 'late',
                'lecture_id' => 999999,
                'student_id' => 999999,
            ])->assertRedirect(route('attendances.index'));
            $this->assertSame($lecture->id, $attendance->fresh()->lecture_id);
            $this->assertSame($student->student_id, $attendance->fresh()->student_id);
            $this->assertTrue($attendance->fresh()->recorded_at->equalTo($recordedAt));

            Carbon::setTestNow($now->copy()->addSecond());
            $this->get(route('attendances.edit', $attendance))->assertOk();
            $this->patch(route('attendances.update', $attendance), ['status' => 'excused'])
                ->assertRedirect(route('attendances.index'));

            Carbon::setTestNow($now->copy()->addSeconds(2));
            $this->get(route('attendances.edit', $attendance))->assertForbidden();
            $this->patch(route('attendances.update', $attendance), ['status' => 'absent'])->assertForbidden();

            $managerStudent = $this->student('Manager Window Student');
            $this->enroll($managerStudent, $section);
            $managerAttendance = $this->attendance($lecture, $managerStudent, 'present');
            DB::table('attendances')->where('id', $managerAttendance->id)
                ->update(['recorded_at' => $recordedAt->copy()->subDay()->toDateTimeString()]);
            $this->signIn($this->manager)->patch(route('attendances.update', $managerAttendance), ['status' => 'late'])
                ->assertForbidden();
            $this->signIn($this->user('admin', 'Window Admin'))->get(route('attendances.edit', $managerAttendance))
                ->assertForbidden();
            $this->get(route('attendances.show', $managerAttendance))->assertOk()
                ->assertDontSee(route('attendances.edit', $managerAttendance));
            $this->assertSame('present', $managerAttendance->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_attendance_requires_enrollment_and_valid_status_and_notes(): void
    {
        $section = $this->section('A', $this->manager);
        $lecture = Lecture::create($this->lectureData($section, 'Attendance Validation'));
        $students = [];

        foreach (['present', 'absent', 'late', 'excused'] as $number => $status) {
            $students[$status] = $this->student('Status Student '.$number);
            $this->enroll($students[$status], $section);
        }

        $this->signIn($this->employee);
        foreach (['present', 'absent', 'late', 'excused'] as $status) {
            $this->postJson(route('attendances.store'), [
                'lecture_id' => $lecture->id,
                'student_id' => $students[$status]->student_id,
                'status' => $status,
                'notes' => $status === 'present' ? str_repeat('N', 254) : null,
            ])->assertRedirect(route('attendances.index'));
        }

        $record = Attendance::where('status', 'present')->sole();
        $this->postJson(route('attendances.store'), [
            'lecture_id' => $lecture->id,
            'student_id' => $record->student_id,
            'status' => 'late',
        ])->assertUnprocessable()->assertJsonValidationErrors('student_id');
        $legacyNote = str_repeat('N', 255);
        $record->update(['notes' => $legacyNote]);
        $this->patchJson(route('attendances.update', $record), ['status' => 'present', 'notes' => $legacyNote])
            ->assertRedirect(route('attendances.index'));
        $this->patchJson(route('attendances.update', $record), ['status' => 'present', 'notes' => str_repeat('X', 255)])
            ->assertUnprocessable()->assertJsonValidationErrors('notes');
        $this->assertSame($legacyNote, $record->fresh()->notes);

        $unregistered = $this->student('Unregistered Student');
        $this->postJson(route('attendances.store'), [
            'lecture_id' => $lecture->id,
            'student_id' => $unregistered->student_id,
            'status' => 'present',
        ])->assertUnprocessable()->assertJsonValidationErrors('student_id');

        $futureEnrollment = $this->student('Future Enrollment Student');
        $this->enroll($futureEnrollment, $section, today()->addDay()->toDateString());
        $this->postJson(route('attendances.store'), [
            'lecture_id' => $lecture->id,
            'student_id' => $futureEnrollment->student_id,
            'status' => 'present',
        ])->assertUnprocessable()->assertJsonValidationErrors('student_id');

        $this->postJson(route('attendances.store'), [
            'lecture_id' => $lecture->id,
            'student_id' => $unregistered->student_id,
            'status' => 'on_time',
        ])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson(route('attendances.store'), [
            'lecture_id' => $lecture->id,
            'student_id' => $unregistered->student_id,
            'status' => 'present',
            'notes' => str_repeat('N', 255),
        ])->assertUnprocessable()->assertJsonValidationErrors('notes');
        $this->assertDatabaseCount('attendances', 4);
    }

    public function test_login_logout_and_expired_sessions_keep_their_redirects(): void
    {
        $employee = $this->user('employee', 'Login Employee');
        $employee->update(['username' => 'employee']);

        $this->withSession(['hw1_role' => 'manager', 'hw1_username' => 'legacy-user'])->post(route('login.post'), [
            'username' => $employee->username,
            'password' => 'test-password',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('user_id', $employee->getKey())
            ->assertSessionHas('department_id', $employee->department_id)
            ->assertSessionHas('user_role', 'employee')
            ->assertSessionMissing('hw1_role')
            ->assertSessionMissing('hw1_username');
        $this->get(route('dashboard'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('lectures.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertRedirect(route('login'));

        $this->actingAs($employee)->withSession([
            'user_id' => 999999,
            'department_id' => $employee->department_id,
            'user_role' => 'employee',
        ])->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('lectures.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertRedirect(route('login'));
    }

    public function test_invalid_and_inactive_accounts_cannot_log_in(): void
    {
        $active = $this->user('employee', 'Active Account');
        $inactive = $this->user('employee', 'Inactive Account');
        $inactive->update(['status' => 'inactive']);

        foreach ([
            ['username' => $active->username, 'password' => 'wrong-password'],
            ['username' => $inactive->username, 'password' => 'test-password'],
            ['username' => 'missing-account', 'password' => 'test-password'],
        ] as $credentials) {
            $this->from(route('login'))->post(route('login.post'), $credentials)
                ->assertRedirect(route('login'))->assertSessionHasErrors('username')
                ->assertSessionMissing('user_id');
            $this->assertGuest();
        }
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $credentials = ['username' => 'missing-account', 'password' => 'test-password'];

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->from(route('login'))->post(route('login.post'), $credentials)->assertSessionHasErrors('username');
        }

        $this->post(route('login.post'), $credentials)->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_database_sessions_rotate_at_login_and_logout(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->user('employee', 'Database Session Employee');
        $cookieName = config('session.cookie');
        $initialId = $this->get(route('login'))->assertOk()->getCookie($cookieName)->getValue();
        $initialToken = session()->token();
        $this->assertDatabaseHas('sessions', ['id' => $initialId]);

        $login = $this->withCookie($cookieName, $initialId)->post(route('login.post'), [
            'username' => $user->username,
            'password' => 'test-password',
        ])->assertRedirect(route('dashboard'));
        $authenticatedId = $login->getCookie($cookieName)->getValue();
        $authenticatedToken = session()->token();
        $this->assertNotSame($initialId, $authenticatedId);
        $this->assertNotSame($initialToken, $authenticatedToken);
        $this->assertDatabaseMissing('sessions', ['id' => $initialId]);
        $this->assertDatabaseHas('sessions', ['id' => $authenticatedId, 'user_id' => $user->getKey()]);

        $this->withCookie($cookieName, $authenticatedId)->get(route('dashboard'))->assertOk();
        $logout = $this->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing('user_id');
        $this->assertNotSame($authenticatedId, $logout->getCookie($cookieName)->getValue());
        $this->assertNotSame($authenticatedToken, session()->token());
        $this->assertDatabaseMissing('sessions', ['id' => $authenticatedId]);
        $this->withCookie($cookieName, $authenticatedId)->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_linked_students_can_only_read_their_own_records(): void
    {
        $studentUser = $this->user('student', 'Student Account');
        $otherUser = $this->user('student', 'Unlinked Account');
        $student = $this->student('Linked Student');
        $peer = $this->student('Classmate Name');
        $section = $this->section('A', $this->manager);
        $otherSection = $this->section('B', $this->employee);
        $this->enroll($student, $section);
        $this->enroll($peer, $section);
        $this->enroll($peer, $otherSection);

        $own = Lecture::create($this->lectureData($section, 'Private Enrolled Lecture'));
        $outside = Lecture::create($this->lectureData($otherSection, 'Other Section Lecture'));
        $beforeEnrollment = Lecture::create($this->lectureData($section, 'Before Enrollment', today()->subMonth()->toDateString()));
        $record = $this->attendance($own, $student, 'present', 'Private attendance note');
        $peerRecord = $this->attendance($own, $peer, 'absent', 'Peer attendance note');
        DB::table('attendance_student_accounts')->insert([
            'user_id' => $studentUser->getKey(),
            'student_id' => $student->getKey(),
        ]);

        $this->post(route('login.post'), ['username' => $studentUser->username, 'password' => 'test-password'])
            ->assertRedirect(route('student.lectures.index'));
        $this->get(route('student.lectures.index'))->assertOk()->assertSee('Private Enrolled Lecture')
            ->assertDontSee('Other Section Lecture')->assertDontSee('Before Enrollment')->assertDontSee('Add Lecture');
        $this->get(route('student.lectures.show', $own))->assertOk()->assertSee('Linked Student')
            ->assertDontSee('Classmate Name')->assertDontSee(route('lectures.edit', $own));
        $this->get(route('student.lectures.show', $outside))->assertNotFound();
        $this->get(route('student.lectures.show', $beforeEnrollment))->assertNotFound();
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->get(route('student.attendances.index'))->assertOk()->assertSee('Private attendance note')
            ->assertDontSee('Peer attendance note')->assertDontSee('Classmate Name');
        $this->get(route('student.attendances.index', ['search' => 'Enrolled Lecture', 'student_id' => $peer->student_id]), $ajax)
            ->assertOk()->assertSee('Private attendance note')->assertDontSee('Peer attendance note');
        $this->get(route('student.attendances.index', ['search' => 'Classmate Name']), $ajax)
            ->assertOk()->assertSee('No attendance records found.');
        $this->get(route('student.attendances.show', $record))->assertOk()->assertSee('Private attendance note')
            ->assertDontSee(route('attendances.edit', $record));
        $this->get(route('student.attendances.show', $peerRecord))->assertNotFound();
        $this->get(route('lectures.index'))->assertForbidden();
        $this->post(route('lectures.store'), [])->assertForbidden();
        $this->post(route('attendances.store'), [])->assertForbidden();
        $this->patch(route('attendances.update', $record), ['status' => 'absent'])->assertForbidden();
        $this->delete(route('attendances.destroy', $record))->assertForbidden();
        $this->assertSame('present', $record->fresh()->status);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.post'), ['username' => $otherUser->username, 'password' => 'test-password'])
            ->assertRedirect(route('student.lectures.index'));
        $this->get(route('student.attendances.index'))->assertForbidden();
        $this->get(route('student.attendances.show', $record))->assertForbidden();
        $this->get(route('dashboard'))->assertForbidden();
    }

    private function user(string $role, string $name, ?int $departmentId = null): User
    {
        $roleId = DB::table('roles')->where('role_name', $role)->value('role_id')
            ?? DB::table('roles')->insertGetId(['role_name' => $role]);
        $username = str($name)->slug()->toString();

        return User::create([
            'full_name' => $name, 'username' => $username, 'email' => $username.'@example.test',
            'password' => Hash::make('test-password'), 'role_id' => $roleId,
            'department_id' => $departmentId ?? $this->departmentId, 'status' => 'active',
        ]);
    }

    private function signIn(User $user): self
    {
        return $this->actingAs($user)->withSession([
            'user_id' => $user->getKey(), 'department_id' => $user->department_id,
            'user_role' => $user->role->role_name,
        ]);
    }

    private function section(string $name, User $instructor): int
    {
        $course = DB::table('courses')->insertGetId([
            'course_name' => 'Computing '.$name, 'course_code' => $name, 'credit_hours' => 3,
            'department_id' => $this->departmentId, 'instructor_id' => $instructor->getKey(),
            'semester_id' => 1, 'academic_year' => '2026',
        ]);

        return DB::table('sections')->insertGetId([
            'section_name' => 'Section '.$name, 'course_id' => $course,
            'instructor_id' => $instructor->getKey(), 'semester_id' => 1, 'capacity' => 30,
        ]);
    }

    private function student(string $name): Student
    {
        return Student::create([
            'full_name' => $name, 'university_id' => 'U'.str($name)->slug(), 'national_id' => 'N'.str($name)->slug(),
            'birth_date' => '2000-01-01', 'phone' => '123456789', 'department_id' => $this->departmentId,
            'academic_year' => '1', 'status' => 'active',
        ]);
    }

    private function enroll(Student $student, int $section, ?string $date = null): void
    {
        DB::table('student_section')->insert([
            'student_id' => $student->getKey(), 'section_id' => $section,
            'registration_date' => $date ?? today()->subWeek()->toDateString(),
        ]);
    }

    private function lectureData(int $section, string $title, ?string $date = null): array
    {
        $details = DB::table('sections')->where('section_id', $section)->first();

        return [
            'title' => $title, 'lecture_date' => $date ?? today()->toDateString(), 'lecture_time' => '09:00',
            'duration' => 60, 'section_id' => $section, 'course_id' => $details->course_id,
            'instructor_id' => $details->instructor_id,
        ];
    }

    private function attendance(Lecture $lecture, Student $student, string $status, ?string $notes = null): Attendance
    {
        return Attendance::create([
            'lecture_id' => $lecture->id, 'student_id' => $student->getKey(), 'status' => $status, 'notes' => $notes,
        ]);
    }
}
