@extends('layouts.app')

@section('title', 'Grade report')
@section('eyebrow', 'Grade report')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">WEIGHTED GRADEBOOK</span><h1>Grade report</h1><p class="muted">Grades recalculate from the assessment weights in your source workbook.</p></div>
        <button class="button button-dark" type="button" onclick="window.print()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V4h10v4M7 17H5.5A1.5 1.5 0 0 1 4 15.5v-5A1.5 1.5 0 0 1 5.5 9h13a1.5 1.5 0 0 1 1.5 1.5v5a1.5 1.5 0 0 1-1.5 1.5H17"/><path d="M7 14h10v6H7zM17 11.5h.01"/></svg> Print report</button>
    </section>
    <div class="term-switcher grade-switcher">
        <form method="POST" action="{{ route('grading-period.update') }}">
            @csrf
            <input type="hidden" name="period" value="midterm">
            <button class="{{ $term === 'midterm' ? 'selected' : '' }}" type="submit" aria-pressed="{{ $term === 'midterm' ? 'true' : 'false' }}">Midterm report <span>30 · 30 · 40</span></button>
        </form>
        <form method="POST" action="{{ route('grading-period.update') }}">
            @csrf
            <input type="hidden" name="period" value="final">
            <button class="{{ $term === 'final' ? 'selected' : '' }}" type="submit" aria-pressed="{{ $term === 'final' ? 'true' : 'false' }}">Final report <span>60% pre-final · 40% midterm</span></button>
        </form>
    </div>
    <section class="grade-summary-grid">
        <article class="summary-card"><span class="summary-card-icon icon-lilac">◎</span><div><small>ACTIVE STUDENTS</small><strong>{{ $activeRows->count() }}</strong></div></article>
        <article class="summary-card"><span class="summary-card-icon icon-mint">↗</span><div><small>{{ $term === 'midterm' ? 'MIDTERM' : 'FINAL' }} AVERAGE</small><strong>{{ number_format($activeRows->avg(fn ($row) => $term === 'midterm' ? $row['result']['midterm']['grade'] : $row['result']['final_grade']) ?? 0, 1) }}<em>%</em></strong></div></article>
        <article class="summary-card"><span class="summary-card-icon icon-blue">✓</span><div><small>PASSING</small><strong>{{ $activeRows->filter(fn ($row) => ($term === 'midterm' ? $row['result']['midterm']['grade'] : $row['result']['final_grade']) >= 75)->count() }}<em> / {{ $activeRows->count() }}</em></strong></div></article>
        <article class="summary-card"><span class="summary-card-icon icon-amber">≋</span><div><small>GRADE SCALE</small><strong>50–100<em> workbook</em></strong></div></article>
    </section>
    <section class="panel grade-report-panel">
        <div class="panel-toolbar grade-report-toolbar"><div><strong class="panel-title">{{ ucfirst($term) }} grades</strong><span class="record-count">{{ $course->course_code }} · {{ $course->section }}</span></div><span class="report-chip"><span></span>Auto-calculated</span></div>
        <div class="table-wrap">
            <table class="data-table grade-table">
                <thead><tr><th>STUDENT</th><th>STUDENT NO.</th><th>MIDTERM GRADE</th><th>PRE-FINAL (60%)</th><th>FINAL GRADE</th><th>POINT</th><th>LETTER</th><th>REMARKS</th></tr></thead>
                <tbody>
                @forelse ($rows as $row)
                    @php($grade = $term === 'midterm' ? $row['result']['midterm']['grade'] : $row['result']['final_grade'])
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($row['student']->first_name, 0, 1).substr($row['student']->last_name, 0, 1)) }}</span><span><strong>{{ $row['student']->last_name }}, {{ $row['student']->first_name }}</strong><small>{{ $row['student']->middle_initial ?: 'Student' }}</small></span></div></td>
                        <td class="mono">{{ $row['student']->student_number }}</td>
                        <td>{{ number_format($row['result']['midterm']['grade'], 2) }}</td>
                        <td>{{ number_format($row['result']['pre_final']['grade'], 2) }}</td>
                        <td class="grade-emphasis">{{ number_format($row['result']['final_grade'], 2) }}</td>
                        <td>{{ is_numeric($row['term_equivalent']['point']) ? number_format($row['term_equivalent']['point'], 2) : $row['term_equivalent']['point'] }}</td>
                        <td><span class="grade-pill">{{ $row['term_equivalent']['letter'] }}</span></td>
                        @php($remarks = $row['remarks'])
                        <td><span class="status-pill {{ $remarks === 'Passed' ? 'status-success' : ($remarks === 'Failed' ? 'status-warning' : 'status-muted') }}">{{ $remarks }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">No students in the gradebook yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="grade-report-note"><span class="info-mark">i</span> Component grades use the workbook’s 50–100 conversion. Final grade = 60% pre-final grade + 40% midterm grade. Equivalents use rounded whole-number ranges.</div>
    </section>
@endsection
