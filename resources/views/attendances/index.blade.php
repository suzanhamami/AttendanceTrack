
@extends('layouts.app')

@section('title', 'Attendance Management')

@section('content')

@include('lectures.navigation')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="fw-bold">{{ $studentView ? 'My Attendance' : 'Attendance Management' }}</h2>
    </div>

    @unless($studentView)
    <div class="d-flex gap-2 flex-wrap">

        @if(in_array(strtolower(auth()->user()->role?->role_name ?? ''), ['admin', 'manager'], true))
            <a href="{{ route('attendances.statistics') }}" class="btn btn-outline-primary">Statistics</a>
            <a href="{{ route('attendances.absence-report') }}" class="btn btn-outline-primary">Absence Report</a>
            <a href="{{ route('attendances.trash') }}"
               class="btn btn-outline-secondary">
                Deleted Records
            </a>
        @endif

        <a href="{{ route('attendances.create') }}" class="btn btn-primary">
            + Record Attendance
        </a>

    </div>
    @endunless
</div>

{{-- HW4 - Query Scope Filters and Dynamic Pagination --}}
<form method="GET" action="{{ route($studentView ? 'student.attendances.index' : 'attendances.index') }}" class="mb-4" data-module4-filters>
    <div class="row g-3">

    {{-- HW4 - Text Search --}}
    <div class="col-12">
        <label for="attendance-search" class="form-label">{{ $studentView ? 'Search Lectures' : 'Search Students' }}</label>
        <input type="text"
               id="attendance-search"
               name="search"
               class="form-control"
               placeholder="{{ $studentView ? 'Search by lecture title...' : 'Search by student name...' }}"
               value="{{ request('search') }}"
               maxlength="255">
    </div>

        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>

                @foreach(['present', 'absent', 'late', 'excused'] as $status)
                    <option value="{{ $status }}"
                        @selected(request('status') == $status)>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Lecture</label>
            <select name="lecture_id" class="form-select">
                <option value="">All Lectures</option>

                @foreach($lectures as $lecture)
                    <option value="{{ $lecture->id }}"
                        @selected(request('lecture_id') == $lecture->id)>
                        {{ $lecture->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Course</label>
            <select name="course_id" class="form-select">
                <option value="">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->course_id }}" @selected(request('course_id') == $course->course_id)>
                        {{ $course->course_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Section</label>
            <select name="section_id" class="form-select">
                <option value="">All Sections</option>
                @foreach($sections as $section)
                    <option value="{{ $section->section_id }}" @selected(request('section_id') == $section->section_id)>
                        {{ $section->section_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Lecture Date</label>
            <input type="date" name="lecture_date" class="form-control" value="{{ request('lecture_date') }}">
        </div>

        <div class="col-md-3">
            <label for="attendance-instructor" class="form-label">Instructor</label>
            <select id="attendance-instructor" name="instructor_id" class="form-select">
                <option value="">All Instructors</option>
                @foreach($instructors as $instructor)
                    <option value="{{ $instructor->user_id }}" @selected(request('instructor_id') == $instructor->user_id)>
                        {{ $instructor->full_name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- HW4 - Records Per Page --}}
        <div class="col-md-3">
            <label class="form-label">Records per Page</label>

            <select name="per_page" class="form-select">
                @foreach([5, 10, 20] as $size)
                    <option value="{{ $size }}"
                        @selected($attendances->perPage() == $size)>
                        {{ $size }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary">
                Filter
            </button>

            <a href="{{ route($studentView ? 'student.attendances.index' : 'attendances.index') }}"
               class="btn btn-secondary" data-module4-reset>
                Reset
            </a>
        </div>

    </div>
</form>

<p class="alert alert-danger" data-filter-error role="alert" hidden>Could not refresh results. Please try again.</p>
<div data-filter-results aria-live="polite">
    @include('attendances.results')
</div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="{{ asset('js/module4-filters.js') }}" defer></script>
@endpush
