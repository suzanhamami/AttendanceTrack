
@extends('layouts.attendance')

@section('title', 'Deleted Attendance Records')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="fw-bold">Deleted Attendance Records</h2>
        <p class="text-muted">
            Review, restore or permanently delete removed attendance records.
        </p>
    </div>

    <a href="{{ route('attendances.index') }}"
       class="btn btn-outline-secondary">
        Back to Attendance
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
                        <th>Deleted At</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($attendances as $attendance)
                        <tr>
                            <td>{{ $attendance->id }}</td>

                            <td>
                                {{ $attendance->lecture?->title ?? 'N/A' }}
                            </td>

                            <td>
                                {{ $attendance->student?->full_name ?? 'Student #' . $attendance->student_id }}
                            </td>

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

                            <td>
                                {{ $attendance->deleted_at?->format('Y-m-d H:i') }}
                            </td>

                            <td>
                                <div class="d-flex gap-2 flex-wrap">

                                    {{-- Restore --}}
                                    <form method="POST"
                                          action="{{ route('attendances.restore', $attendance->id) }}">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                                class="btn btn-success btn-sm">
                                            Restore
                                        </button>
                                    </form>

                                    {{-- Permanent Delete --}}
                                    <form method="POST"
                                          action="{{ route('attendances.forceDelete', $attendance->id) }}"
                                          onsubmit="return confirm('Permanently delete this attendance record? This action cannot be undone.')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-outline-danger btn-sm">
                                            Delete Permanently
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No deleted attendance records found.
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
