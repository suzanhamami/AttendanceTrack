@extends('layouts.app')

@section('content')
<div class="card shadow-sm col-md-8 mx-auto">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold">Edit Course: {{ $course->course_name }}</h5>
    </div>
    <div class="card-body p-4">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('courses.update', $course->course_id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Course Name</label>
                    <input type="text" name="course_name" class="form-control" value="{{ old('course_name', $course->course_name) }}" required>
                    @error('course_name')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Course Code</label>
                    <input type="text" name="course_code" class="form-control" value="{{ old('course_code', $course->course_code) }}" required>
                    @error('course_code')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Credit Hours (1-6)</label>
                    <input type="number" name="credit_hours" class="form-control" min="1" max="6" value="{{ old('credit_hours', $course->credit_hours) }}" required>
                    @error('credit_hours')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select" required>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->department_id }}" {{ old('department_id', $course->department_id) == $dept->department_id ? 'selected' : '' }}>
                                {{ $dept->department_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('department_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Semester</label>
                    <select name="semester_id" class="form-select" required>
                        @foreach($semesters as $sem)
                            <option value="{{ $sem->semester_id }}" {{ old('semester_id', $course->semester_id) == $sem->semester_id ? 'selected' : '' }}>
                                {{ $sem->semester_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('semester_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Instructor</label>
                    <select name="instructor_id" class="form-select" required>
                        @foreach($instructors as $inst)
                            <option value="{{ $inst->user_id }}" {{ old('instructor_id', $course->instructor_id) == $inst->user_id ? 'selected' : '' }}>
                                {{ $inst->full_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('instructor_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Academic Year</label>
                    <input type="text" name="academic_year" class="form-control" value="{{ old('academic_year', $course->academic_year) }}" required>
                    @error('academic_year')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12">
                    <label class="form-label">Prerequisite Course (Optional)</label>
                    <select name="prerequisite_id" class="form-select">
                        <option value="">-- None --</option>
                        @foreach($prerequisites as $prereq)
                            <option value="{{ $prereq->course_id }}" {{ old('prerequisite_id', $course->prerequisite_id) == $prereq->course_id ? 'selected' : '' }}>
                                {{ $prereq->course_code }} - {{ $prereq->course_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('prerequisite_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12">
                    <label class="form-label">Description (Optional)</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description', $course->description) }}</textarea>
                    @error('description')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mt-4 text-end">
                <a href="{{ route('courses.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Course</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    document.querySelector('form[action*="courses"]').addEventListener('submit', function (e) {
        const name = this.querySelector('[name="course_name"]').value.trim();
        const code = this.querySelector('[name="course_code"]').value.trim();
        const credits = parseInt(this.querySelector('[name="credit_hours"]').value, 10);

        if (name.length < 3 || name.length > 100) {
            e.preventDefault();
            alert('Course name must be between 3 and 100 characters.');
            return;
        }

        if (!/^[A-Za-z]{2,5}[0-9]{2,4}$/.test(code)) {
            e.preventDefault();
            alert('Course code must follow a valid format like CS101 or SE202.');
            return;
        }

        if (isNaN(credits) || credits < 1 || credits > 6) {
            e.preventDefault();
            alert('Credit hours must be a number between 1 and 6.');
        }
    });
</script>
@endpush