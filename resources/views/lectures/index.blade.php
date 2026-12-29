
@extends('layouts.app')

@section('title', 'Lecture Management')

@section('content')

@include('lectures.navigation')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="fw-bold">{{ $studentView ? 'My Lectures' : 'Lecture Management' }}</h2>
    </div>

    @unless($studentView)
    <div class="d-flex gap-2 flex-wrap">

        @if(in_array(strtolower(auth()->user()->role?->role_name ?? ''), ['admin', 'manager'], true))
            <a href="{{ route('lectures.trash') }}"
               class="btn btn-outline-secondary">
                Deleted Records
            </a>
        @endif

        <a href="{{ route('lectures.create') }}" class="btn btn-primary">
            + Add Lecture
        </a>

    </div>
    @endunless
</div>

{{-- HW4 - Query Scope Filters and Dynamic Pagination --}}
<form method="GET" action="{{ route($studentView ? 'student.lectures.index' : 'lectures.index') }}" class="mb-4" data-module4-filters>
    <div class="row g-3">

    {{-- HW4 - Text Search --}}
    <div class="col-12">
        <label for="lecture-search" class="form-label">Search Lectures</label>
        <input type="text"
               id="lecture-search"
               name="search"
               class="form-control"
               placeholder="Search by lecture title..."
               value="{{ request('search') }}"
               maxlength="255">
    </div>

        <div class="col-md-3">
            <label class="form-label">Course</label>
            <select name="course_id" class="form-select">
                <option value="">All Courses</option>

                @foreach($courses as $course)
                    <option value="{{ $course->course_id }}"
                        @selected(request('course_id') == $course->course_id)>
                        {{ $course->course_name ?? 'Course #' . $course->course_id }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Section</label>
            <select name="section_id" class="form-select">
                <option value="">All Sections</option>

                @foreach($sections as $section)
                    <option value="{{ $section->section_id }}"
                        @selected(request('section_id') == $section->section_id)>
                        {{ $section->section_name ?? 'Section #' . $section->section_id }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <label for="lecture-instructor" class="form-label">Instructor</label>
            <select id="lecture-instructor" name="instructor_id" class="form-select">
                <option value="">All Instructors</option>
                @foreach($instructors as $instructor)
                    <option value="{{ $instructor->user_id }}" @selected(request('instructor_id') == $instructor->user_id)>
                        {{ $instructor->full_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Lecture Date</label>
            <input type="date"
                   name="lecture_date"
                   class="form-control"
                   value="{{ request('lecture_date') }}">
        </div>

        {{-- HW4 - Dynamic Pagination --}}
        <div class="col-md-2">
            <label class="form-label">Lectures per Page</label>
            <select name="per_page" class="form-select">
                @foreach([5, 10, 20] as $size)
                    <option value="{{ $size }}"
                        @selected($lectures->perPage() == $size)>
                        {{ $size }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary">
                Filter
            </button>

            <a href="{{ route($studentView ? 'student.lectures.index' : 'lectures.index') }}"
               class="btn btn-secondary" data-module4-reset>
                Reset
            </a>
        </div>

    </div>
</form>

<p class="alert alert-danger" data-filter-error role="alert" hidden>Could not refresh results. Please try again.</p>
<div data-filter-results aria-live="polite">
    @include('lectures.results')
</div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="{{ asset('js/module4-filters.js') }}" defer></script>
@endpush
