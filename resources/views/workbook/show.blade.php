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
        <div class="workbook-heading-actions">
            <button class="button button-dark" type="button" data-open-modal="workbook-template-preview">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5z"/><circle cx="12" cy="12" r="2.5"/></svg>
                Preview template
            </button>
            <a class="button button-light" href="{{ route($routePrefix.'.index', $courseQuery) }}">All workbook sheets</a>
        </div>
    </section>

    @include('workbook._filters', [
        'filterAction' => route($routePrefix.'.show', ['sheet' => $sheetSlug]),
        'clearFilterUrl' => route($routePrefix.'.show', ['sheet' => $sheetSlug] + ($course instanceof \App\Models\Course ? ['course' => $course->id] : [])),
    ])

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

    <dialog class="app-modal pdf-preview-modal" id="workbook-template-preview" aria-labelledby="workbook-template-title">
        <div class="pdf-preview-modal-bar">
            <a href="{{ route($routePrefix.'.preview', ['sheet' => $sheetSlug] + $courseQuery) }}" target="_blank" rel="noopener">
                Open in new tab
            </a>
            <button class="modal-close" type="button" data-close-modal aria-label="Close preview">&times;</button>
        </div>
        <iframe
            class="pdf-preview-frame"
            data-src="{{ route($routePrefix.'.preview', ['sheet' => $sheetSlug] + $courseQuery) }}"
            title="{{ $sheet['title'] }} PDF preview"
        ></iframe>
    </dialog>
@endsection
