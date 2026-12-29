
@extends('layouts.app')

@section('title', 'Lecture Details')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold">Lecture Details</h2>
        <p class="text-muted">
            View lecture information and attendance.
        </p>
    </div>

    <a href="{{ route($studentView ? 'student.lectures.index' : 'lectures.index') }}"
       class="btn btn-secondary">
        Back to Lectures
    </a>
</div>

<div class="card mb-4">
    <div class="card-body p-4">

        <h4 class="fw-bold mb-4">
            {{ $lecture->title }}
        </h4>

        <table class="table table-bordered">

            <tbody>

                <tr>
                    <th width="30%">Lecture ID</th>
                    <td>{{ $lecture->id }}</td>
                </tr>

                <tr>
                    <th>Lecture Title</th>
                    <td>{{ $lecture->title }}</td>
                </tr>

                <tr>
                    <th>Date</th>
                    <td>
                        {{ $lecture->lecture_date->format('Y-m-d') }}
                    </td>
                </tr>

                <tr>
                    <th>Time</th>
                    <td>{{ $lecture->lecture_time }}</td>
                </tr>

                <tr>
                    <th>Duration</th>
                    <td>{{ $lecture->duration }} minutes</td>
                </tr>

                <tr>
                    <th>Section</th>
                    <td>
                        {{ $lecture->section?->section_name ?? 'Section #' . $lecture->section_id }}
                    </td>
                </tr>

                <tr>
                    <th>Course</th>
                    <td>
                        {{ $lecture->course?->course_name ?? 'Course #' . $lecture->course_id }}
                    </td>
                </tr>

                <tr>
                    <th>Instructor</th>
                    <td>
                        {{ $lecture->instructor?->full_name ?? 'User #' . $lecture->instructor_id }}
                    </td>
                </tr>

            </tbody>

        </table>

        @unless($studentView)
        <a href="{{ route('lectures.edit', $lecture->id) }}"
           class="btn btn-warning">
            Edit Lecture
        </a>
        @endunless

    </div>
</div>

<div class="card">
    <div class="card-body p-4">

        <h4 class="fw-bold mb-3">
            {{ $studentView ? 'My Attendance' : 'Attendance Records' }}
        </h4>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($lecture->attendances as $attendance)

                        <tr>
                            <td>{{ $attendance->student_id }}</td>

                            <td>
                                {{ $attendance->student?->full_name ?? 'Student #' . $attendance->student_id }}
                            </td>

                            <td>
                                @if($attendance->status === 'present')
                                    <span class="badge bg-success">
                                        Present
                                    </span>

                                @elseif($attendance->status === 'absent')
                                    <span class="badge bg-danger">
                                        Absent
                                    </span>

                                @elseif($attendance->status === 'late')
                                    <span class="badge bg-warning text-dark">
                                        Late
                                    </span>

                                @elseif($attendance->status === 'excused')
                                    <span class="badge bg-info text-dark">
                                        Excused
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $attendance->notes ?? '-' }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="4"
                                class="text-center text-muted py-4">
                                No attendance records for this lecture.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>
</div>

@endsection
