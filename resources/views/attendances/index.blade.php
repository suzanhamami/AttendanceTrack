
@extends('layouts.attendance')

@section('title', 'Attendance Management')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="fw-bold">Attendance Management</h2>
        <p class="text-muted">Manage student attendance records.</p>
    </div>

    <div class="d-flex gap-2 flex-wrap">

        <a href="{{ route('attendances.statistics') }}"
           class="btn btn-outline-primary">
            Statistics
        </a>

        {{-- HW4 - Deleted Records (Manager Only) --}}
        @if(strtolower(auth()->user()?->role?->role_name ?? '') === 'manager')
            <a href="{{ route('attendances.trash') }}"
               class="btn btn-outline-secondary">
                Deleted Records
            </a>
        @endif

        <a href="{{ route('attendances.create') }}" class="btn btn-primary">
            + Record Attendance
        </a>

    </div>
</div>

{{-- HW4 - Query Scope Filters and Dynamic Pagination --}}
<form method="GET" action="{{ route('attendances.index') }}" class="mb-4">
    <div class="row g-3">

    {{-- HW4 - Text Search --}}
    <div class="col-12">
        <label class="form-label">Search Students</label>
        <input type="text"
               name="search"
               class="form-control"
               placeholder="Search by student name..."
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

            <a href="{{ route('attendances.index') }}"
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
                        <th>Lecture</th>
                        <th>Student</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Recorded At</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($attendances as $attendance)
                        <tr>
                            <td>{{ $attendance->id }}</td>
                            <td>{{ $attendance->lecture?->title ?? 'N/A' }}</td>
                            <td>{{ $attendance->student?->full_name ?? 'Student #' . $attendance->student_id }}</td>

                            <td>
                                <span class="badge {{ [
                                    'present' => 'bg-success',
                                    'absent' => 'bg-danger',
                                    'late' => 'bg-warning text-dark',
                                    'excused' => 'bg-info text-dark'
                                ][$attendance->status] ?? 'bg-secondary' }}">
                                    {{ ucfirst($attendance->status) }}
                                </span>
                            </td>

                            <td>{{ $attendance->notes ?? '-' }}</td>
                            <td>{{ $attendance->recorded_at?->format('Y-m-d H:i') ?? '-' }}</td>

                            <td>
                                <div class="d-flex gap-1 flex-wrap">

                                    <a href="{{ route('attendances.show', $attendance->id) }}"
                                       class="btn btn-info btn-sm text-white">
                                        View
                                    </a>

                                    <a href="{{ route('attendances.edit', $attendance->id) }}"
                                       class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    @if(strtolower(auth()->user()?->role?->role_name ?? '') === 'manager')
                                        <form method="POST"
                                              action="{{ route('attendances.destroy', $attendance->id) }}"
                                              onsubmit="return confirm('Delete this attendance record? You can restore it from Deleted Records.')">
                                            @csrf
                                            @method('DELETE')

                                            <button class="btn btn-danger btn-sm" type="submit">
                                                Delete
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                No attendance records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- HW4 - Pagination --}}
        <div class="d-flex justify-content-center mt-3">
            {{ $attendances->links('pagination::bootstrap-5') }}
        </div>

    </div>
</div>

@endsection
