@extends('layouts.app')

@section('title', 'Workbook sheets')
@section('eyebrow', 'Workbook sheets')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">{{ $course ? $course->course_code.' · '.$course->section : 'WORKBOOK STRUCTURE' }}</span>
            <h1>Workbook sheets</h1>
            <p class="muted">
                @if ($isAdmin || $isOversight)
                    Review saved workbook data for a teacher’s course. These sheets are read-only.
                @elseif ($course)
                    Live workbook view for {{ $course->course_code }} · {{ $course->section }}. Saved roster, attendance, and assessment data appears automatically.
                @else
                    Choose a course to view its saved workbook data.
                @endif
            </p>
        </div>
    </section>

    @if ($isAdmin || $isOversight)
        <form method="GET" action="{{ route($routePrefix.'.index') }}" class="panel workbook-course-filter">
            <label for="workbook-course"><span>TEACHER COURSE</span>
                <select class="select-input" id="workbook-course" name="course" required>
                    @forelse ($courses as $option)
                        <option value="{{ $option->id }}" @selected($course?->id === $option->id)>{{ $option->course_code }} · {{ $option->section }} — {{ $option->teacher?->name ?? 'Unassigned' }}</option>
                    @empty
                        <option value="">No teacher courses available</option>
                    @endforelse
                </select>
            </label>
            @if ($courses->isNotEmpty())<button class="button button-primary" type="submit">View course</button>@endif
        </form>
    @endif

    <section class="workbook-sheet-grid" aria-label="Workbook worksheets">
        @foreach ($sheets as $slug => $sheet)
            <a class="workbook-sheet-card" href="{{ route($routePrefix.'.show', ['sheet' => $slug] + $courseQuery) }}">
                <span class="workbook-sheet-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <strong>{{ $sheet['title'] }}</strong>
                <span class="muted">{{ $sheet['description'] }}</span>
                <small>{{ count($sheet['sections']) }} {{ \Illuminate\Support\Str::plural('table', count($sheet['sections'])) }} · Live data</small>
            </a>
        @endforeach
    </section>
@endsection
