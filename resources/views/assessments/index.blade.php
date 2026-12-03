@extends('layouts.app')

@section('title', 'Assessments')
@section('eyebrow', 'Assessments')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">ASSESSMENT WORKSPACE</span><h1>Assessments</h1><p class="muted">Enter scores by assessment. Weighted grades update automatically.</p></div>
        <button type="button" class="button button-dark" data-open-modal="new-assessment" aria-controls="new-assessment" aria-haspopup="dialog"><span class="button-plus">＋</span> New assessment</button>
    </section>
    <div class="term-switcher">
        <a class="{{ $term === 'midterm' ? 'selected' : '' }}" href="{{ route('assessments.index', ['term' => 'midterm']) }}">Midterm <span>30 · 30 · 40</span></a>
        <a class="{{ $term === 'final' ? 'selected' : '' }}" href="{{ route('assessments.index', ['term' => 'final']) }}">Final <span>30 · 30 · 15 · 25</span></a>
    </div>
    <section class="panel assessment-workspace">
        <div class="assessment-toolbar">
            <div class="assessment-picker-wrap">
                <label class="field-label" for="assessment-picker">SELECT ASSESSMENT</label>
                <select id="assessment-picker" class="select-input assessment-picker" data-assessment-picker>
                    @foreach ($assessments as $assessment)
                        <option value="{{ route('assessments.index', ['term' => $term, 'assessment' => $assessment->id]) }}" @selected($selectedAssessment?->id === $assessment->id)>{{ $assessment->title }}</option>
                    @endforeach
                </select>
            </div>
            @if ($selectedAssessment)
                @php($weight = $categoryWeights[$selectedAssessment->category] ?? 0)
                <div class="assessment-summary"><div class="summary-stat"><span>MAX SCORE</span><strong>{{ number_format($selectedAssessment->max_score, 0) }} <small>pts</small></strong></div><span class="summary-divider"></span><div class="summary-stat"><span>GRADE WEIGHT</span><strong>{{ number_format($weight * 100, 0) }}<small>%</small></strong></div><a class="button button-small button-light" href="{{ route('assessments.edit', $selectedAssessment) }}">Edit assessment</a></div>
            @endif
        </div>
        @if ($selectedAssessment)
            <div class="assessment-info-strip"><span class="assessment-info-icon">i</span><span><strong>{{ $categoryLabels[$selectedAssessment->category] }}</strong> · {{ ucfirst($term) }} · Scores are scaled from 50–100 before the category weight is applied.</span></div>
            <form method="POST" action="{{ route('assessments.scores', $selectedAssessment) }}">
                @csrf
                <div class="table-wrap score-table-wrap">
                    <table class="data-table score-table">
                        <thead><tr><th>STUDENT</th><th>STUDENT NO.</th><th class="score-entry-heading">SCORE <span>/ {{ number_format($selectedAssessment->max_score, 0) }}</span></th><th>ENTRY</th></tr></thead>
                        <tbody>
                        @foreach ($students as $student)
                            @php($score = $scores->get($student->id))
                            <tr>
                                <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}</span><span><strong>{{ $student->last_name }}, {{ $student->first_name }}</strong><small>{{ $student->middle_initial ?: 'Student' }}</small></span></div></td>
                                <td class="mono">{{ $student->student_number }}</td>
                                <td class="score-input-cell"><input class="text-input score-input" name="scores[{{ $student->id }}]" type="number" min="0" max="{{ $selectedAssessment->max_score }}" step="0.01" value="{{ old('scores.'.$student->id, $score) }}" placeholder="—" aria-label="Score for {{ $student->first_name }} {{ $student->last_name }}"></td>
                                <td>@if ($score !== null)<span class="entry-pill entered">Entered</span>@else<span class="entry-pill pending">Pending</span>@endif</td>
                            </tr>
                        @endforeach
                        @if ($students->isEmpty())<tr><td colspan="4" class="empty-state">Add students to your roster to enter scores.</td></tr>@endif
                        </tbody>
                    </table>
                </div>
                <div class="score-footer"><span>Leave a score blank to clear it. Blank entries count as zero in the grade calculation.</span><button class="button button-primary" type="submit">Save scores <span>→</span></button></div>
            </form>
        @else
            <div class="empty-state roomy-empty">No {{ $term }} assessments yet. Create one to start entering scores.</div>
        @endif
    </section>
    <dialog class="app-modal" id="new-assessment" aria-labelledby="assessment-modal-title" @if ($errors->hasAny(['term', 'category', 'title', 'max_score'])) data-auto-open @endif>
        <div class="modal-header">
            <div><span class="eyebrow">ASSESSMENT WORKSPACE</span><h2 id="assessment-modal-title">Create an assessment</h2><p class="muted">Add a quiz, written work, performance task, or final output item.</p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
        </div>
        <form class="assessment-add-form modal-content" method="POST" action="{{ route('assessments.store') }}">
            @csrf
            <input type="hidden" name="term" value="{{ $term }}">
            @include('partials.modal-errors')
            <label><span>Assessment title</span><input class="text-input" name="title" value="{{ old('title') }}" placeholder="e.g. Reflection paper" required></label>
            <label><span>Category</span><select class="select-input" name="category" required>
                <option value="written" @selected(old('category') === 'written')>Written works ({{ number_format(($categoryWeights['written'] ?? 0) * 100) }}%)</option>
                <option value="performance" @selected(old('category') === 'performance')>Performance tasks ({{ number_format(($categoryWeights['performance'] ?? 0) * 100) }}%)</option>
                <option value="major" @selected(old('category') === 'major')>Major exam ({{ number_format(($categoryWeights['major'] ?? 0) * 100) }}%)</option>
                @if ($term === 'final')<option value="final_output" @selected(old('category') === 'final_output')>Final output ({{ number_format(($categoryWeights['final_output'] ?? 0) * 100) }}%)</option>@endif
            </select></label>
            <label><span>Maximum score</span><input class="text-input" name="max_score" type="number" min="0.01" max="10000" step="0.01" value="{{ old('max_score') }}" placeholder="100" required></label>
            <div class="modal-actions"><button class="button button-light" type="button" data-close-modal>Cancel</button><button class="button button-primary" type="submit">Create assessment</button></div>
        </form>
    </dialog>
@endsection
