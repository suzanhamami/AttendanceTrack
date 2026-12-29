<nav class="d-flex gap-2 mb-4" aria-label="Lectures and attendance">
    <a class="btn btn-outline-primary" href="{{ route($studentView ? 'student.lectures.index' : 'lectures.index') }}">
        {{ $studentView ? 'My Lectures' : 'Lectures' }}
    </a>
    <a class="btn btn-outline-primary" href="{{ route($studentView ? 'student.attendances.index' : 'attendances.index') }}">
        {{ $studentView ? 'My Attendance' : 'Attendance' }}
    </a>
</nav>
