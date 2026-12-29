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

                                    <a href="{{ route($studentView ? 'student.lectures.show' : 'lectures.show', $lecture->id) }}"
                                       class="btn btn-info btn-sm text-white">
                                        View
                                    </a>

                                    @unless($studentView)
                                    <a href="{{ route('lectures.edit', $lecture->id) }}"
                                       class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    @if(in_array(strtolower(auth()->user()->role?->role_name ?? ''), ['admin', 'manager'], true))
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
                                    @endunless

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
