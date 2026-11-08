@extends('layouts.attendance')

@section('title', 'Attendance Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>Attendance Management</h2>
        <p class="text-muted">Manage student attendance records.</p>
    </div>
    <a href="{{ route('attendances.create') }}" class="btn btn-primary">
        + Record Attendance
    </a>
</div>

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
                                       class="btn btn-info btn-sm text-white">View</a>

                                    <a href="{{ route('attendances.edit', $attendance->id) }}"
                                       class="btn btn-warning btn-sm">Edit</a>

                                    @if(strtolower(auth()->user()?->role?->role_name ?? '') === 'manager')
                                        <form method="POST"
                                              action="{{ route('attendances.destroy', $attendance->id) }}"
                                              onsubmit="return confirm('Delete this record?')">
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
    </div>
</div>
@endsection