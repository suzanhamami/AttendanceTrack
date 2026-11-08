@extends('layouts.attendance')

@section('title', 'Record Attendance')

@section('content')
<h2 class="mb-4">Record Attendance</h2>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('attendances.store') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label">Lecture</label>
                <select name="lecture_id" class="form-select" required>
                    <option value="">Select Lecture</option>
                    @foreach($lectures as $lecture)
                        <option value="{{ $lecture->id }}"
                            {{ old('lecture_id') == $lecture->id ? 'selected' : '' }}>
                            {{ $lecture->title }}
                            ({{ $lecture->lecture_date->format('Y-m-d') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select Student</option>
                    @foreach($students as $student)
                        <option value="{{ $student->student_id }}"
                            {{ old('student_id') == $student->student_id ? 'selected' : '' }}>
                            {{ $student->full_name ?? 'Student #' . $student->student_id }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">
                    The student must be enrolled in the lecture's section.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    <option value="">Select Status</option>
                    @foreach(['present', 'absent', 'late', 'excused'] as $status)
                        <option value="{{ $status }}"
                            {{ old('status') === $status ? 'selected' : '' }}>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Notes (Optional)</label>
                <textarea name="notes" class="form-control"
                          maxlength="255" rows="3">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                Save Attendance
            </button>
            <a href="{{ route('attendances.index') }}"
               class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
@endsection