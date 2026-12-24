@extends('layouts.app')

@section('title', 'Courses Management - AttendanceTrack')
@section('page-title', 'Courses Management')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="mb-0 fw-bold text-primary">
            <i class="bi bi-book-half me-1"></i> Courses List
        </h5>
        <div>
            @if(Auth::check() && (optional(Auth::user()->role)->role_name === 'manager' || Auth::user()->role_id == 1))
                <a href="{{ route('courses.trash') }}" class="btn btn-outline-danger btn-sm me-1">
                    <i class="bi bi-trash me-1"></i> Trash
                </a>
            @endif
            <a href="{{ route('courses.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add New Course
            </a>
        </div>
    </div>

    <!-- Course Statistics by Academic Year (Query Builder) -->
   
    @if($countsByYear->count() || $countsByDepartment->count())
        <div class="card-body py-2 bg-white border-bottom small d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="d-flex flex-wrap gap-3">
                @if($countsByYear->count())
                    <div>
                        <strong class="me-1 text-muted">By Year:</strong>
                        @foreach($countsByYear as $stat)
                            <span class="badge bg-primary-subtle text-primary me-1">
                                {{ $stat->academic_year }}: {{ $stat->total }}
                            </span>
                        @endforeach
                    </div>
                @endif

                @if($countsByDepartment->count())
                    <div>
                        <strong class="me-1 text-muted">By Department:</strong>
                        @foreach($countsByDepartment as $stat)
                            <span class="badge bg-success-subtle text-success me-1">
                                {{ $stat->department }}: {{ $stat->total }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Items Per Page Selector (Ajax-enabled) -->
            <div class="d-flex align-items-center gap-2">
                <label for="perPageSelect" class="text-muted mb-0">Show:</label>
                <select name="per_page" id="perPageSelect" form="courseFilterForm" class="form-select form-select-sm filter-input" style="width: auto;">
                    <option value="5" {{ request('per_page', 10) == 5 ? 'selected' : '' }}>5</option>
                    <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                    <option value="20" {{ request('per_page', 10) == 20 ? 'selected' : '' }}>20</option>
                </select>
            </div>
        </div>
    @endif
    <!-- Dynamic Multi-Filter Bar (jQuery Ajax) -->
    <div class="card-body bg-light border-bottom">
        <form id="courseFilterForm" method="GET" action="{{ route('courses.index') }}" class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" id="searchInput" class="form-control form-control-sm" placeholder="Search course name..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <select name="department_id" class="form-select form-select-sm filter-input">
                    <option value="">-- All Departments --</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->department_id }}" {{ request('department_id') == $dept->department_id ? 'selected' : '' }}>
                            {{ $dept->department_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="semester_id" class="form-select form-select-sm filter-input">
                    <option value="">-- All Semesters --</option>
                    @foreach($semesters as $sem)
                        <option value="{{ $sem->semester_id }}" {{ request('semester_id') == $sem->semester_id ? 'selected' : '' }}>
                            {{ $sem->semester_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="instructor_id" class="form-select form-select-sm filter-input">
                    <option value="">-- All Instructors --</option>
                    @foreach($instructors as $inst)
                        <option value="{{ $inst->user_id }}" {{ request('instructor_id') == $inst->user_id ? 'selected' : '' }}>
                            {{ $inst->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="text" name="academic_year" id="yearInput" class="form-control form-control-sm" placeholder="Year (e.g. 2026-2027)" value="{{ request('academic_year') }}">
            </div>
            <div class="col-md-1">
                <button type="button" id="resetFiltersBtn" class="btn btn-outline-secondary btn-sm w-100" title="Reset Filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Courses Grid View (Updated dynamically via Ajax) -->
    <div id="coursesTableContainer">
        @include('courses.partials.table')
    </div>
</div>
@endsection

@push('scripts')
<!-- jQuery for Dynamic Ajax Search -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    $(document).ready(function () {
        let searchTimer;

        function fetchCourses(url = "{{ route('courses.index') }}") {
            $.ajax({
                url: url,
                type: 'GET',
                data: $('#courseFilterForm').serialize(),
                success: function (html) {
                    $('#coursesTableContainer').html(html);
                }
            });
        }

        // Live search while typing (with a short 300ms delay)
        $('#searchInput, #yearInput').on('keyup', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => fetchCourses(), 300);
        });

        // Instant filter on dropdown change
        $('.filter-input').on('change', function () {
            fetchCourses();
        });

        // Prevent full page reload if Enter is pressed
        $('#courseFilterForm').on('submit', function (e) {
            e.preventDefault();
            fetchCourses();
        });

        // Reset all filters cleanly
        $('#resetFiltersBtn').on('click', function () {
            $('#courseFilterForm')[0].reset();
            fetchCourses();
        });

        // Handle pagination clicks without page reload
        $(document).on('click', '#coursesTableContainer .pagination a', function (e) {
            e.preventDefault();
            const pageUrl = $(this).attr('href');
            $.ajax({
                url: pageUrl,
                type: 'GET',
                success: function (html) {
                    $('#coursesTableContainer').html(html);
                }
            });
        });
    });
</script>
@endpush