
@extends('layouts.attendance')

@section('title', 'Lecture Management')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="fw-bold">Lecture Management</h2>
        <p class="text-muted">View and manage university lectures.</p>
    </div>

    <div class="d-flex gap-2 flex-wrap">

        {{-- HW4 - Deleted Records (Manager Only) --}}
        @if(strtolower(auth()->user()?->role?->role_name ?? '') === 'manager')
            <a href="{{ route('lectures.trash') }}"
               class="btn btn-outline-secondary">
                Deleted Records
            </a>
        @endif

        <a href="{{ route('lectures.create') }}" class="btn btn-primary">
            + Add Lecture
        </a>

    </div>
</div>

{{-- HW4 - Query Scope Filters and Dynamic Pagination --}}
<form method="GET" action="{{ route('lectures.index') }}" class="mb-4">
    <div class="row g-3">

    {{-- HW4 - Text Search --}}
    <div class="col-12">
        <label class="form-label">Search Lectures</label>
        <input type="text"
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

            <a href="{{ route('lectures.index') }}"
               class="btn btn-secondary">
                Reset
            </a>
        </div>

    </div>
</form>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Duration</th>
                        <th>Section</th>
                        <th>Course</th>
                        <th>Instructor</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($lectures as $lecture)
                        <tr>
                            <td>{{ $lecture->id }}</td>
                            <td>{{ $lecture->title }}</td>
                            <td>{{ $lecture->lecture_date->format('Y-m-d') }}</td>
                            <td>{{ $lecture->lecture_time }}</td>
                            <td>{{ $lecture->duration }} min</td>
                            <td>{{ $lecture->section?->section_name ?? 'N/A' }}</td>
                            <td>{{ $lecture->course?->course_name ?? 'N/A' }}</td>
                            <td>{{ $lecture->instructor?->full_name ?? 'N/A' }}</td>

                            <td>
                                <div class="d-flex gap-1 flex-wrap">

                                    <a href="{{ route('lectures.show', $lecture->id) }}"
                                       class="btn btn-info btn-sm text-white">
                                        View
                                    </a>

                                    <a href="{{ route('lectures.edit', $lecture->id) }}"
                                       class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    @if(strtolower(auth()->user()?->role?->role_name ?? '') === 'manager')
                                        <form action="{{ route('lectures.destroy', $lecture->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Delete this lecture? You can restore it from Deleted Records.')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-danger btn-sm">
                                                Delete
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                No lectures found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- HW4 - Pagination --}}
        <div class="d-flex justify-content-center mt-3">
            {{ $lectures->links('pagination::bootstrap-5') }}
        </div>

    </div>
</div>

@endsection
