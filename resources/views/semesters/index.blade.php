@extends('layouts.app')

@section('title', 'Semesters Management - AttendanceTrack')
@section('page-title', 'Semesters Management')

@section('content')
<div class="row g-4">
    <!-- Add New Semester -->
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-plus-circle me-1"></i> Add Semester</h6>
            </div>
            <div class="card-body">
                <form action="{{ route('semesters.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Semester Name</label>
                        <input type="text" name="semester_name" class="form-control" value="{{ old('semester_name') }}" placeholder="e.g. Fall 2026" required>
                        @error('semester_name')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Start Date</label>
                        <input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}" required>
                        @error('start_date')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">End Date</label>
                        <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}" required>
                        @error('end_date')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save Semester</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Semesters Table -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-calendar3 me-1"></i> All Semesters</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Semester Name</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($semesters as $sem)
                                <tr>
                                    <td>{{ $sem->semester_id }}</td>
                                    <td class="fw-semibold">{{ $sem->semester_name }}</td>
                                    <td>{{ $sem->start_date }}</td>
                                    <td>{{ $sem->end_date }}</td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSemModal{{ $sem->semester_id }}">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>

                                        <form action="{{ route('semesters.destroy', $sem->semester_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this semester?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Edit Modal -->
                                <div class="modal fade" id="editSemModal{{ $sem->semester_id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form action="{{ route('semesters.update', $sem->semester_id) }}" method="POST" class="modal-content">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h6 class="modal-title fw-bold">Edit Semester</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Semester Name</label>
                                                    <input type="text" name="semester_name" class="form-control" value="{{ $sem->semester_name }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Start Date</label>
                                                    <input type="date" name="start_date" class="form-control" value="{{ $sem->start_date }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">End Date</label>
                                                    <input type="date" name="end_date" class="form-control" value="{{ $sem->end_date }}" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No semesters found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                {{ $semesters->links() }}
            </div>
        </div>
    </div>
</div>
@endsection