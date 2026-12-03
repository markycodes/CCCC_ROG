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

    @include('workbook._filters', [
        'filterAction' => route($routePrefix.'.index'),
        'clearFilterUrl' => route($routePrefix.'.index', $course instanceof \App\Models\Course ? ['course' => $course->id] : []),
    ])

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
