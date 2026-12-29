@extends('layouts.app')

@section('title', 'Absence Report')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <h2 class="fw-bold mb-0">Absence Report</h2>
    <a href="{{ route('attendances.index') }}" class="btn btn-outline-secondary">Back to Attendance</a>
</div>

<p class="text-muted">Rates use recorded classes since enrollment. Present and late count as attendance. Only absent marks count toward the 25% warning threshold.</p>

<form method="GET" action="{{ route('attendances.absence-report') }}" class="row g-2 align-items-end mb-4">
    <div class="col-sm-6">
        <label for="absence-section" class="form-label">Section</label>
        <select id="absence-section" name="section_id" class="form-select">
            <option value="">All Sections</option>
            @foreach($sections as $section)
                <option value="{{ $section->section_id }}" @selected($sectionId == $section->section_id)>
                    {{ $section->section_name }} ({{ $section->course?->course_name }})
                </option>
            @endforeach
        </select>
        @error('section_id')
            <div class="text-danger">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-primary">Filter</button>
    </div>
</form>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Section</th>
                        <th>Lectures</th>
                        <th>Unrecorded</th>
                        <th>Attendance Rate</th>
                        <th>Absences</th>
                        <th>Excused</th>
                        <th>Absence Rate</th>
                        <th>Warning</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report as $row)
                        <tr>
                            <td>{{ $row->full_name }} (#{{ $row->student_id }})</td>
                            <td>{{ $row->course_name }}</td>
                            <td>{{ $row->section_name }}</td>
                            <td>{{ $row->lecture_count }}</td>
                            <td>{{ max(0, $row->lecture_count - $row->recorded_count) }}</td>
                            <td>
                                {{ $row->recorded_count
                                    ? number_format($row->attended_count * 100 / $row->recorded_count, 2).'%'
                                    : '—' }}
                            </td>
                            <td>{{ $row->absence_count }}</td>
                            <td>{{ $row->excused_count }}</td>
                            <td>
                                {{ $row->recorded_count
                                    ? number_format($row->absence_count * 100 / $row->recorded_count, 2).'%'
                                    : '—' }}
                            </td>
                            <td>
                                @if($row->recorded_count > 0 && $row->absence_count * 4 > $row->recorded_count)
                                    <span class="badge text-bg-danger">Above 25%</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center py-4">No enrolled students found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $report->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
