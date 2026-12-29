@extends('layouts.app')

@section('title', 'Attendance Details')

@section('content')
<h2 class="mb-4">Attendance Details</h2>

<div class="card">
    <div class="card-body p-4">
        <table class="table table-bordered">
            <tr>
                <th width="35%">Record ID</th>
                <td>{{ $attendance->id }}</td>
            </tr>
            <tr>
                <th>Lecture</th>
                <td>{{ $attendance->lecture?->title ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Student</th>
                <td>{{ $attendance->student?->full_name ?? 'Student #' . $attendance->student_id }}</td>
            </tr>
            <tr>
                <th>Status</th>
                <td>{{ ucfirst($attendance->status) }}</td>
            </tr>
            <tr>
                <th>Notes</th>
                <td>{{ $attendance->notes ?? '-' }}</td>
            </tr>
            <tr>
                <th>Recorded At</th>
                <td>{{ $attendance->recorded_at?->format('Y-m-d H:i') ?? '-' }}</td>
            </tr>
        </table>

        @if(!$studentView && $attendance->canBeEdited())
        <a href="{{ route('attendances.edit', $attendance->id) }}"
           class="btn btn-warning">Edit</a>
        @endif
        <a href="{{ route($studentView ? 'student.attendances.index' : 'attendances.index') }}"
           class="btn btn-secondary">Back</a>
    </div>
</div>
@endsection
