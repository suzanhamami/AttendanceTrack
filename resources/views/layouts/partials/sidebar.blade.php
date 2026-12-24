@php
    $isManager = Auth::check() && (optional(Auth::user()->role)->role_name === 'manager' || Auth::user()->role_id == 1);
@endphp

<aside class="app-sidebar" id="appSidebar">
    <a href="{{ Route::has('courses.index') ? route('courses.index') : '#' }}" class="sidebar-brand">
        <span class="sidebar-brand-icon">
            <i class="bi bi-mortarboard-fill"></i>
        </span>
        <span>AttendanceTrack</span>
    </a>

    {{-- Module 1: Users & Roles --}}
    <div class="sidebar-section-label">Administration</div>
    <ul class="sidebar-nav">
        <li>
            @if(Route::has('users.index'))
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <span><i class="bi bi-people me-2"></i> Users &amp; Roles</span>
                </a>
            @else
                <a href="#" class="nav-link disabled-link">
                    <span><i class="bi bi-people me-2"></i> Users &amp; Roles</span>
                    <span class="badge bg-secondary bg-opacity-25 text-light fw-normal">M1</span>
                </a>
            @endif
        </li>
    </ul>

    {{-- Module 2: Courses & Subjects --}}
    <div class="sidebar-section-label">Academic Courses</div>
    <ul class="sidebar-nav">
        <li>
            <a href="{{ route('courses.index') }}" class="nav-link {{ request()->routeIs('courses.index', 'courses.show', 'courses.edit') ? 'active' : '' }}">
                <span><i class="bi bi-book-half me-2"></i> All Courses</span>
            </a>
        </li>
        <li>
            <a href="{{ route('courses.create') }}" class="nav-link {{ request()->routeIs('courses.create') ? 'active' : '' }}">
                <span><i class="bi bi-plus-circle me-2"></i> Add Course</span>
            </a>
        </li>
        @if($isManager && Route::has('courses.trash'))
            <li>
                <a href="{{ route('courses.trash') }}" class="nav-link {{ request()->routeIs('courses.trash') ? 'active' : '' }}">
                    <span><i class="bi bi-trash me-2"></i> Trashed Courses</span>
                </a>
            </li>
        @endif
        @if($isManager && Route::has('departments.index'))
            <li>
                <a href="{{ route('departments.index') }}" class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
                    <span><i class="bi bi-building me-2"></i> Departments</span>
                </a>
            </li>
        @endif
        @if($isManager && Route::has('semesters.index'))
            <li>
                <a href="{{ route('semesters.index') }}" class="nav-link {{ request()->routeIs('semesters.*') ? 'active' : '' }}">
                    <span><i class="bi bi-calendar3 me-2"></i> Semesters</span>
                </a>
            </li>
        @endif
    </ul>

    {{-- Module 3: Students & Sections --}}
    <div class="sidebar-section-label">Students &amp; Sections</div>
    <ul class="sidebar-nav">
        <li>
            @if(Route::has('students.index'))
                <a href="{{ route('students.index') }}" class="nav-link {{ request()->routeIs('students.*') ? 'active' : '' }}">
                    <span><i class="bi bi-person-badge me-2"></i> Students</span>
                </a>
            @else
                <a href="#" class="nav-link disabled-link">
                    <span><i class="bi bi-person-badge me-2"></i> Students</span>
                    <span class="badge bg-secondary bg-opacity-25 text-light fw-normal">M3</span>
                </a>
            @endif
        </li>
        <li>
            @if(Route::has('sections.index'))
                <a href="{{ route('sections.index') }}" class="nav-link {{ request()->routeIs('sections.*') ? 'active' : '' }}">
                    <span><i class="bi bi-diagram-3 me-2"></i> Sections</span>
                </a>
            @else
                <a href="#" class="nav-link disabled-link">
                    <span><i class="bi bi-diagram-3 me-2"></i> Sections</span>
                    <span class="badge bg-secondary bg-opacity-25 text-light fw-normal">M3</span>
                </a>
            @endif
        </li>
    </ul>

    {{-- Module 4: Lectures & Attendance --}}
    <div class="sidebar-section-label">Attendance</div>
    <ul class="sidebar-nav">
        <li>
            @if(Route::has('lectures.index'))
                <a href="{{ route('lectures.index') }}" class="nav-link {{ request()->routeIs('lectures.*') ? 'active' : '' }}">
                    <span><i class="bi bi-calendar-event me-2"></i> Lectures</span>
                </a>
            @else
                <a href="#" class="nav-link disabled-link">
                    <span><i class="bi bi-calendar-event me-2"></i> Lectures</span>
                    <span class="badge bg-secondary bg-opacity-25 text-light fw-normal">M4</span>
                </a>
            @endif
        </li>
        <li>
            @if(Route::has('attendance.index'))
                <a href="{{ route('attendance.index') }}" class="nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                    <span><i class="bi bi-clipboard-check me-2"></i> Attendance Logs</span>
                </a>
            @else
                <a href="#" class="nav-link disabled-link">
                    <span><i class="bi bi-clipboard-check me-2"></i> Attendance Logs</span>
                    <span class="badge bg-secondary bg-opacity-25 text-light fw-normal">M4</span>
                </a>
            @endif
        </li>
    </ul>

    {{-- Module 5: Exams & Grades --}}
    <div class="sidebar-section-label">Evaluation</div>
    <ul class="sidebar-nav mb-4">
        <li>
            @if(Route::has('exams.index'))
                <a href="{{ route('exams.index') }}" class="nav-link {{ request()->routeIs('exams.*') ? 'active' : '' }}">
                    <span><i class="bi bi-file-earmark-text me-2"></i> Exams</span>
                </a>
            @else
                <a href="#" class="nav-link disabled-link">
                    <span><i class="bi bi-file-earmark-text me-2"></i> Exams</span>
                    <span class="badge bg-secondary bg-opacity-25 text-light fw-normal">M5</span>
                </a>
            @endif
        </li>
        <li>
            @if(Route::has('grades.index'))
                <a href="{{ route('grades.index') }}" class="nav-link {{ request()->routeIs('grades.*') ? 'active' : '' }}">
                    <span><i class="bi bi-award me-2"></i> Grades</span>
                </a>
            @else
                <a href="#" class="nav-link disabled-link">
                    <span><i class="bi bi-award me-2"></i> Grades</span>
                    <span class="badge bg-secondary bg-opacity-25 text-light fw-normal">M5</span>
                </a>
            @endif
        </li>
    </ul>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>