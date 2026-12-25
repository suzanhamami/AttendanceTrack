
@extends('layouts.attendance')

@section('title', 'Attendance Statistics')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="fw-bold">Attendance Statistics</h2>
        <p class="text-muted mb-0">
            View student attendance statistics for individual lectures.
        </p>
    </div>

    <a href="{{ route('attendances.index') }}"
       class="btn btn-outline-secondary">
        Back to Attendance
    </a>
</div>

{{-- Lecture Selection --}}
<div class="card shadow-sm mb-4">
    <div class="card-body">

        <form method="GET"
              action="{{ route('attendances.statistics') }}">

            <div class="row align-items-end g-3">

                <div class="col-md-9">

                    <label for="lecture_id" class="form-label fw-bold">
                        Select Lecture
                    </label>

                    <select name="lecture_id"
                            id="lecture_id"
                            class="form-select"
                            required>

                        <option value="">Choose a lecture</option>

                        @foreach ($lectures as $lecture)

                            <option value="{{ $lecture->id }}"
                                @selected(request('lecture_id') == $lecture->id)>

                                {{ $lecture->title }}
                                | {{ $lecture->course?->course_name ?? 'N/A' }}
                                | {{ $lecture->section?->section_name ?? 'Section #' . $lecture->section_id }}
                                | {{ $lecture->lecture_date->format('Y-m-d') }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-md-3">

                    <button type="submit"
                            class="btn btn-primary w-100">
                        View Statistics
                    </button>

                </div>

            </div>

            @error('lecture_id')
                <div class="text-danger mt-2">
                    {{ $message }}
                </div>
            @enderror

        </form>

    </div>
</div>

@if ($selectedLecture)

    {{-- Lecture Information --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <h4 class="fw-bold mb-3">
                {{ $selectedLecture->title }}
            </h4>

            <div class="row g-3">

                <div class="col-md-4">
                    <span class="text-muted">Course</span>
                    <div class="fw-semibold">
                        {{ $selectedLecture->course?->course_name ?? 'N/A' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <span class="text-muted">Section</span>
                    <div class="fw-semibold">
                        {{ $selectedLecture->section?->section_name ?? 'Section #' . $selectedLecture->section_id }}
                    </div>
                </div>

                <div class="col-md-4">
                    <span class="text-muted">Lecture Date</span>
                    <div class="fw-semibold">
                        {{ $selectedLecture->lecture_date->format('Y-m-d') }}
                    </div>
                </div>

            </div>

        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        @foreach ([
            ['Enrolled Students', $totalStudents, 'primary'],
            ['Present', $present, 'success'],
            ['Absent', $absent, 'danger'],
            ['Late', $late, 'warning'],
            ['Excused', $excused, 'info'],
            ['Not Recorded', $notRecorded, 'secondary'],
        ] as $item)

            <div class="col-6 col-md-4 col-xl-2">

                <div class="card shadow-sm h-100">
                    <div class="card-body">

                        <p class="text-muted small mb-2">
                            {{ $item[0] }}
                        </p>

                        <h3 class="fw-bold text-{{ $item[2] }} mb-0">
                            {{ $item[1] }}
                        </h3>

                    </div>
                </div>

            </div>

        @endforeach

    </div>

    {{-- Attendance Rates --}}
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">

                    <h6 class="text-muted">Present Rate</h6>

                    <h2 class="fw-bold text-success">
                        {{ number_format($presentRate, 2) }}%
                    </h2>

                    <p class="text-muted small mb-0">
                        Students marked Present out of all enrolled students.
                    </p>

                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">

                    <h6 class="text-muted">Recording Completion</h6>

                    <h2 class="fw-bold text-primary">
                        {{ number_format($recordedRate, 2) }}%
                    </h2>

                    <p class="text-muted small mb-0">
                        Percentage of enrolled students whose attendance
                        has been recorded.
                    </p>

                </div>
            </div>
        </div>

    </div>

{{-- Section-Level Statistics --}}
<div class="card shadow-sm mb-4">

    <div class="card-header bg-white">
        <h5 class="mb-0">Section Attendance Overview</h5>
    </div>

    <div class="card-body">

        <div class="row g-3">

            <div class="col-md-6">

                <div class="border rounded p-3 h-100">

                    <h6 class="text-muted">
                        Total Section Attendance Records
                    </h6>

                    <h2 class="fw-bold text-primary">
                        {{ $totalSectionRecords }}
                    </h2>

                    <p class="text-muted small mb-0">
                        Total attendance entries across all active
                        lectures in this section.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="border rounded p-3 h-100">

                    <h6 class="text-muted">
                        Average Records per Lecture
                    </h6>

                    <h2 class="fw-bold text-primary">
                        {{ number_format($averagePerLecture, 2) }}
                    </h2>

                    <p class="text-muted small mb-0">
                        Average number of attendance entries per lecture,
                        including lectures with no recorded attendance.
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

    {{-- Attendance Distribution --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Attendance Distribution</h5>
        </div>

        <div class="card-body">

            @foreach ([
                ['Present', $present, 'success'],
                ['Absent', $absent, 'danger'],
                ['Late', $late, 'warning'],
                ['Excused', $excused, 'info'],
                ['Not Recorded', $notRecorded, 'secondary'],
            ] as $item)

                @php
                    $percentage = $totalStudents > 0
                        ? round(($item[1] / $totalStudents) * 100, 2)
                        : 0;
                @endphp

                <div class="mb-3">

                    <div class="d-flex justify-content-between mb-2">

                        <span>{{ $item[0] }}</span>

                        <span>
                            {{ $item[1] }} / {{ $totalStudents }}
                            ({{ $percentage }}%)
                        </span>

                    </div>

                    <div class="progress" style="height: 12px;">

                        <div class="progress-bar bg-{{ $item[2] }}"
                             role="progressbar"
                             @style(['width: ' . $percentage . '%'])
                             aria-label="{{ $item[0] }}"
                             aria-valuenow="{{ $percentage }}"
                             aria-valuemin="0"
                             aria-valuemax="100">
                        </div>

                    </div>

                </div>

            @endforeach

        </div>

    </div>

    {{-- Individual Student Attendance --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Student Attendance Report</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Status</th>
                            <th>Recorded At</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($studentStatistics as $student)

                            @php
                                $statusColor = match ($student->status) {
                                    'present' => 'success',
                                    'absent' => 'danger',
                                    'late' => 'warning',
                                    'excused' => 'info',
                                    default => 'secondary',
                                };
                            @endphp

                            <tr>

                                <td>{{ $student->student_id }}</td>

                                <td>{{ $student->full_name }}</td>

                                <td>
                                    <span class="badge bg-{{ $statusColor }}">
                                        {{ $student->status
                                            ? ucfirst($student->status)
                                            : 'Not Recorded' }}
                                    </span>
                                </td>

                                <td>
                                    {{ $student->recorded_at
                                        ? \Illuminate\Support\Carbon::parse($student->recorded_at)->format('Y-m-d H:i')
                                        : '—' }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="4"
                                    class="text-center text-muted py-4">
                                    No students enrolled in this section.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <p class="text-muted small">
        Statistics include students currently enrolled in the selected
        lecture's section. Deleted attendance records are excluded.
        Unrecorded attendance is not classified as absent.
    </p>

@else

    <div class="card shadow-sm">
        <div class="card-body text-center py-5">

            <h5>Select a Lecture</h5>

            <p class="text-muted mb-0">
                Choose a lecture above to view its attendance statistics
                and individual student attendance records.
            </p>

        </div>
    </div>

@endif

@endsection
