@php
    /** @var \App\Models\User|null $user */
    $user = Auth::user();
@endphp

<div class="card-body p-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Course Name</th>
                    <th>Prerequisite</th>
                    <th>Credit Hours</th>
                    <th>Semester</th>
                    <th>Instructor</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($courses as $course)
                    <tr>
                        <td class="fw-bold">{{ $course->course_code }}</td>
                        <td>{{ $course->course_name }}</td>

                        <!-- Prerequisite Visual Badge -->
                        <td>
                            @if($course->prerequisite)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                    <i class="bi bi-arrow-return-right me-1"></i>{{ $course->prerequisite->course_code }}
                                </span>
                                <small class="d-block text-muted">{{ $course->prerequisite->course_name }}</small>
                            @else
                                <span class="text-muted small fst-italic">None</span>
                            @endif
                        </td>

                        <td>{{ $course->credit_hours }} hrs</td>
                        <td>{{ $course->semester->semester_name ?? 'N/A' }}</td>
                        <td>{{ $course->instructor->full_name ?? 'N/A' }}</td>
                        <td>
                            @if($course->status === 'active')
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('courses.show', $course->course_id) }}" class="btn btn-sm btn-outline-info" title="View Details">
                                <i class="bi bi-eye"></i>
                            </a>

                            @if($user && $user->canWriteCourses())
                                <a href="{{ route('courses.edit', $course->course_id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            @endif

                            {{-- Manager & Admin exclusive actions: status toggle & delete --}}
                            @if($user && $user->canManageCourses())
                                <form action="{{ route('courses.toggle-status', $course->course_id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Status">
                                        <i class="bi bi-toggle2-on"></i> Toggle
                                    </button>
                                </form>

                                <form action="{{ route('courses.destroy', $course->course_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this course?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">No matching courses found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card-footer bg-white">
    {{ $courses->withQueryString()->links() }}
</div>