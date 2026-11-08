@extends('layouts.attendance')
@section('title', 'Dashboard - AttendanceTrack')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">AttendanceTrack Dashboard</h2>
        <p class="text-muted mb-0">University lectures and student attendance, all in one place.</p>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card h-100"><div class="card-body p-4">
        <div class="text-muted">Lectures</div><div class="display-5 fw-bold">{{ $lectureCount }}</div>
        <a href="{{ route('lectures.index') }}" class="btn btn-primary mt-2">Manage Lectures</a>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body p-4">
        <div class="text-muted">Attendance Records</div><div class="display-5 fw-bold">{{ $attendanceCount }}</div>
        <a href="{{ route('attendances.index') }}" class="btn btn-primary mt-2">Manage Attendance</a>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body p-4">
        <div class="text-muted">Students</div><div class="display-5 fw-bold">{{ $studentCount }}</div>
        <span class="text-muted small">Registered in MySQL</span>
    </div></div></div>
</div>
<div class="card"><div class="card-body p-4">
    <h5 class="fw-bold mb-3">Quick Actions</h5>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('lectures.index') }}">View All Lectures</a>
        <a class="btn btn-outline-primary" href="{{ route('lectures.create') }}">Add Lecture</a>
        <a class="btn btn-outline-primary" href="{{ route('attendances.index') }}">View Attendance</a>
        <a class="btn btn-outline-primary" href="{{ route('attendances.create') }}">Record Attendance</a>
    </div>
</div></div>
@endsection
