
@extends('layouts.attendance')

@section('title', 'Edit Lecture')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold">Edit Lecture</h2>
        <p class="text-muted">
            Update lecture information in MySQL.
        </p>
    </div>

    <a href="{{ route('lectures.index') }}"
       class="btn btn-secondary">
        Back to Lectures
    </a>
</div>

<div class="card">
    <div class="card-body p-4">

        <form action="{{ route('lectures.update', $lecture->id) }}"
              method="POST">

            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Lecture Title</label>

                <input type="text"
                       name="title"
                       class="form-control"
                       value="{{ old('title', $lecture->title) }}"
                       minlength="3"
                       maxlength="200"
                       required>
            </div>

            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">Lecture Date</label>

                    <input type="date"
                           name="lecture_date"
                           class="form-control"
                           value="{{ old('lecture_date', $lecture->lecture_date->format('Y-m-d')) }}"
                           
                           required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Lecture Time</label>

                    <input type="time"
                           name="lecture_time"
                           class="form-control"
                           value="{{ old('lecture_time', substr((string) $lecture->lecture_time, 0, 5)) }}"
                           required>
                </div>

            </div>

            <div class="mb-3">
                <label class="form-label">Duration (minutes)</label>

                <input type="number"
                       name="duration"
                       class="form-control"
                       value="{{ old('duration', $lecture->duration) }}"
                       min="1"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Section</label>

                <select name="section_id"
                        class="form-select"
                        required>

                    <option value="">Select Section</option>

                    @foreach($sections as $section)
                        <option value="{{ $section->section_id }}"
                            {{ old('section_id', $lecture->section_id) == $section->section_id ? 'selected' : '' }}>

                            {{ $section->section_name ?? 'Section #' . $section->section_id }}

                        </option>
                    @endforeach

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Course</label>

                <select name="course_id"
                        class="form-select"
                        required>

                    <option value="">Select Course</option>

                    @foreach($courses as $course)
                        <option value="{{ $course->course_id }}"
                            {{ old('course_id', $lecture->course_id) == $course->course_id ? 'selected' : '' }}>

                            {{ $course->course_name ?? 'Course #' . $course->course_id }}

                        </option>
                    @endforeach

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Instructor</label>

                <select name="instructor_id"
                        class="form-select"
                        required>

                    <option value="">Select Instructor</option>

                    @foreach($instructors as $instructor)
                        <option value="{{ $instructor->user_id }}"
                            {{ old('instructor_id', $lecture->instructor_id) == $instructor->user_id ? 'selected' : '' }}>

                            {{ $instructor->full_name ?? $instructor->username }}

                        </option>
                    @endforeach

                </select>

                <small class="text-muted">
                    The course and instructor must match the selected section.
                </small>
            </div>

            <div class="d-flex gap-2">

                <button type="submit" class="btn btn-primary">
                    Update Lecture
                </button>

                <a href="{{ route('lectures.index') }}"
                   class="btn btn-outline-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>
</div>

@endsection
