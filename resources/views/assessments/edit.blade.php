@extends('layouts.app')

@section('title', 'Edit assessment')
@section('eyebrow', 'Assessments')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">ASSESSMENT WORKSPACE</span><h1>Edit assessment</h1><p class="muted">Changes recalculate grades for {{ $course->course_code }}.</p></div>
        <a class="button button-light" href="{{ route('assessments.index', ['term' => $assessment->term, 'assessment' => $assessment->id]) }}">← Back to assessments</a>
    </section>
    <form method="POST" action="{{ route('assessments.update', $assessment) }}" class="admin-create-form">
        @csrf
        @method('PATCH')
        <section class="panel admin-form-section">
            <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>Assessment details</strong><small>Saved student scores stay attached to this assessment.</small></div></div>
            <div class="admin-form-grid">
                <label><span>Assessment title</span><input class="text-input" name="title" value="{{ old('title', $assessment->title) }}" required></label>
                <label><span>Term</span><select class="select-input" name="term" required>
                    <option value="midterm" @selected(old('term', $assessment->term) === 'midterm')>Midterm</option>
                    <option value="final" @selected(old('term', $assessment->term) === 'final')>Final</option>
                </select></label>
                <label><span>Category</span><select class="select-input" name="category" required>
                    <option value="written" @selected(old('category', $assessment->category) === 'written')>Written works</option>
                    <option value="performance" @selected(old('category', $assessment->category) === 'performance')>Performance tasks</option>
                    <option value="major" @selected(old('category', $assessment->category) === 'major')>Major exam</option>
                    <option value="final_output" @selected(old('category', $assessment->category) === 'final_output')>Final output (final term only)</option>
                </select></label>
                <label><span>Maximum score</span><input class="text-input" name="max_score" type="number" min="0.01" step="0.01" max="10000" value="{{ old('max_score', $assessment->max_score) }}" required></label>
            </div>
        </section>
        <div class="admin-form-actions"><span>Maximum score cannot be lower than an already saved score.</span><button class="button button-primary" type="submit">Save assessment <span>→</span></button></div>
    </form>
@endsection
