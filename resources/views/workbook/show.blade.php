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
        @php
            $sheetTypography = match ($sheetSlug) {
                'student-names', 'attendance-record', 'performance-tasks', 'written-works', 'major-exams' => [
                    'family' => 'Tahoma, sans-serif',
                    'size' => 12,
                    'weight' => 'normal',
                ],
                default => [
                    'family' => 'Calibri, sans-serif',
                    'size' => 12,
                    'weight' => 'normal',
                ],
            };
            $isGradeScale = $loop->first && in_array($sheetSlug, ['rog-midterm-grade', 'rog-final-grade'], true);

            if ($isGradeScale) {
                $sheetTypography = [
                    'family' => 'Tahoma, sans-serif',
                    'size' => $sheetSlug === 'rog-midterm-grade' ? 8 : 10,
                    'weight' => 'bold',
                ];
            }
        @endphp
        <section
            @class([
                'panel',
                'workbook-sheet-panel',
                'workbook-sheet-panel--grade-scale' => $isGradeScale,
            ])
            style="--workbook-sheet-font-family: {{ $sheetTypography['family'] }}; --workbook-sheet-font-size: {{ $sheetTypography['size'] }}pt; --workbook-sheet-cell-weight: {{ $sheetTypography['weight'] }};"
        >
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
                                    @php
                                        $cellClass = match (true) {
                                            $loop->index === 1 && ! $isGradeScale => 'workbook-student-number',
                                            $sheetSlug === 'major-exams' && $loop->index >= 5 => 'workbook-major-exam-score',
                                            in_array($sheetSlug, ['rog-midterm-grade', 'rog-final-grade'], true)
                                                && ! $isGradeScale
                                                && $loop->index >= 5 => 'workbook-grade-result',
                                            default => null,
                                        };
                                    @endphp
                                    <td class="{{ $cellClass ?? 'workbook-cell' }}">{{ $cell ?? '' }}</td>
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

    <details class="workbook-sheet-switcher">
        <summary aria-label="Toggle workbook page menu">
            <span>Workbook pages</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="workbook-sheet-switcher-panel">
            <p class="workbook-sheet-switcher-title">Switch workbook page</p>
            <nav aria-label="Workbook pages">
                <ul>
                    @foreach ($sheets as $slug => $availableSheet)
                        <li>
                            <a
                                @class([
                                    'workbook-sheet-switcher-link',
                                    'is-active' => $slug === $sheetSlug,
                                ])
                                href="{{ route($routePrefix.'.show', ['sheet' => $slug] + $courseQuery) }}"
                                aria-current="{{ $slug === $sheetSlug ? 'page' : 'false' }}"
                            >
                                <span class="workbook-sheet-switcher-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="workbook-sheet-switcher-name">{{ $availableSheet['title'] }}</span>
                                @if ($slug === $sheetSlug)
                                    <span class="workbook-sheet-switcher-current">Current</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </details>

    <dialog @class([
        'app-modal',
        'pdf-preview-modal',
        'pdf-preview-modal-landscape' => in_array($sheetSlug, [
            'grading-sheet-midterm',
            'grading-sheet-finals',
            'attendance-record',
            'performance-tasks',
            'written-works',
        ], true),
    ]) id="workbook-template-preview" aria-labelledby="workbook-template-title">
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
