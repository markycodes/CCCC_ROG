@extends('layouts.app')

@section('title', $sheet['title'])
@section('eyebrow', 'Workbook sheets')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">WORKBOOK SHEET</span>
            <h1>{{ $sheet['title'] }}</h1>
            <p class="muted">{{ $sheet['description'] }} @if ($course) Live data for {{ $course->course_code }} · {{ $course->section }}@if (($isAdmin || $isOversight) && $course->teacher) · {{ $course->teacher->name }}@endif.@else Select a course to view teacher-saved data.@endif</p>
        </div>
        <a class="button button-light" href="{{ route($routePrefix.'.index', $courseQuery) }}">All workbook sheets</a>
    </section>

    @if (($isAdmin || $isOversight) && $courses->isNotEmpty())
        <form method="GET" action="{{ route($routePrefix.'.show', ['sheet' => $sheetSlug]) }}" class="panel workbook-course-filter">
            <label for="workbook-course"><span>TEACHER COURSE</span>
                <select class="select-input" id="workbook-course" name="course" required>
                    @foreach ($courses as $option)
                        <option value="{{ $option->id }}" @selected($course?->id === $option->id)>{{ $option->course_code }} · {{ $option->section }} — {{ $option->teacher?->name ?? 'Unassigned' }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-primary" type="submit">View course</button>
        </form>
    @endif

    <section class="panel workbook-formula-panel">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">WORKBOOK FORMULA</span>
                <p>{{ $sheet['formula'] }}</p>
            </div>
        </div>
    </section>

    @foreach ($sheet['sections'] as $section)
        <section class="panel workbook-sheet-panel">
            <div class="panel-heading">
                <div>
                    <span class="eyebrow">{{ strtoupper($sheet['title']) }}</span>
                    <h2>{{ $section['title'] }}</h2>
                </div>
                <span class="workbook-empty-badge">{{ count($section['rows']) }} {{ \Illuminate\Support\Str::plural('row', count($section['rows'])) }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            @foreach ($section['columns'] as $column)
                                <th>{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($section['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td>{{ $cell ?? '—' }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td class="empty-state" colspan="{{ count($section['columns']) }}">No saved records yet for this course.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
@endsection
