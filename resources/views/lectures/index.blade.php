
@extends('layouts.attendance')

@section('title', 'Lecture Management')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold">Lecture Management</h2>
        <p class="text-muted">View and manage university lectures.</p>
    </div>

    <a href="{{ route('lectures.create') }}" class="btn btn-primary">
        + Add Lecture
    </a>
</div>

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
                                       class="btn btn-info btn-sm text-white">View</a>

                                    <a href="{{ route('lectures.edit', $lecture->id) }}"
                                       class="btn btn-warning btn-sm">Edit</a>

                                    @if(strtolower(auth()->user()?->role?->role_name ?? '') === 'manager')
                                        <form action="{{ route('lectures.destroy', $lecture->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Delete this lecture?')">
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
    </div>
</div>

@endsection
