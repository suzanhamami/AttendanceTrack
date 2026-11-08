@extends('layouts.attendance')

@section('title', 'Edit Attendance')

@section('content')
<h2 class="mb-4">Edit Attendance</h2>

<div class="card">
    <div class="card-body p-4">
        <p><strong>Lecture:</strong>
            {{ $attendance->lecture?->title ?? 'N/A' }}
        </p>
        <p><strong>Student:</strong>
            {{ $attendance->student?->full_name ?? 'Student #' . $attendance->student_id }}
        </p>

        <form method="POST"
              action="{{ route('attendances.update', $attendance->id) }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Attendance Status</label>
                <select name="status" class="form-select" required>
                    @foreach(['present', 'absent', 'late', 'excused'] as $status)
                        <option value="{{ $status }}"
                            {{ old('status', $attendance->status) === $status ? 'selected' : '' }}>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control"
                          maxlength="255" rows="3">{{ old('notes', $attendance->notes) }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                Update Attendance
            </button>
            <a href="{{ route('attendances.index') }}"
               class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
@endsection