
@extends('layouts.attendance')

@section('title', 'Deleted Lectures')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>Deleted Lectures</h2>
        <p class="text-muted">
            Restore or permanently delete removed lectures.
        </p>
    </div>

    <a href="{{ route('lectures.index') }}" class="btn btn-secondary">
        Back to Lectures
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Lecture Date</th>
                        <th>Deleted At</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($lectures as $lecture)
                        <tr>
                            <td>{{ $lecture->id }}</td>
                            <td>{{ $lecture->title }}</td>
                            <td>{{ $lecture->lecture_date?->format('Y-m-d') }}</td>
                            <td>{{ $lecture->deleted_at?->format('Y-m-d H:i') }}</td>

                            <td>
                                <div class="d-flex gap-2 flex-wrap">

                                    {{-- Restore --}}
                                    <form method="POST"
                                          action="{{ route('lectures.restore', $lecture->id) }}">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="btn btn-success btn-sm">
                                            Restore
                                        </button>
                                    </form>

                                    {{-- Permanent Delete --}}
                                    <form method="POST"
                                          action="{{ route('lectures.forceDelete', $lecture->id) }}"
                                          onsubmit="return confirm('Permanently delete this lecture? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Delete Permanently
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">
                                No deleted lectures found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $lectures->links('pagination::bootstrap-5') }}
        </div>

    </div>
</div>

@endsection
