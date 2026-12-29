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

                                    <a href="{{ route($studentView ? 'student.attendances.show' : 'attendances.show', $attendance->id) }}"
                                       class="btn btn-info btn-sm text-white">
                                        View
                                    </a>

                                    @unless($studentView)
                                    @if($attendance->canBeEdited())
                                        <a href="{{ route('attendances.edit', $attendance->id) }}"
                                           class="btn btn-warning btn-sm">
                                            Edit
                                        </a>
                                    @endif

                                    @if(in_array(strtolower(auth()->user()->role?->role_name ?? ''), ['admin', 'manager'], true))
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
                                    @endunless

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
