@extends('layouts.app')

@section('title', 'Past assessments')
@section('eyebrow', 'Past assessments')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">ASSESSMENT ARCHIVE</span>
            <h1>Past assessments</h1>
            <p class="muted">Search assessments saved across all your courses.</p>
        </div>
    </section>
    <section class="panel">
        <div class="panel-toolbar">
            <div>
                <strong class="panel-title">Assessment archive</strong>
                <span class="record-count">{{ $assessments->total() }} {{ \Illuminate\Support\Str::plural('assessment', $assessments->total()) }}</span>
            </div>
            <form method="GET" action="{{ route('past-assessments.index') }}" class="search-form">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search title, course, or category" aria-label="Search past assessments">
                @if ($search !== '')
                    <a href="{{ route('past-assessments.index') }}" class="search-clear" aria-label="Clear search">×</a>
                @endif
            </form>
        </div>
        <div class="table-wrap">
            <table class="data-table" data-server-table>
                <thead>
                    <tr><th>ASSESSMENT</th><th>COURSE</th><th>TERM</th><th>CATEGORY</th><th>MAX SCORE</th><th>CREATED</th></tr>
                </thead>
                <tbody>
                @forelse ($assessments as $assessment)
                    <tr class="relative">
                        <td>
                            <a class="after:absolute after:inset-0 after:content-['']" href="{{ route('past-assessments.show', $search !== '' ? ['assessment' => $assessment, 'q' => $search] : ['assessment' => $assessment]) }}">
                                <strong>{{ $assessment->title }}</strong>
                            </a>
                        </td>
                        <td>
                            <div class="student-cell">
                                <span><strong>{{ $assessment->course->course_code }}</strong><small>{{ $assessment->course->course_title }} · {{ $assessment->course->section }}</small></span>
                            </div>
                        </td>
                        <td>{{ ucfirst($assessment->term) }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $assessment->category)) }}</td>
                        <td>{{ number_format($assessment->max_score, 2) }}</td>
                        <td>{{ $assessment->created_at->format('M j, Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-state">
                            @if ($search !== '')
                                No past assessments found. Try a different title, course, or category.
                            @else
                                No past assessments found. Assessments you create will appear here.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($assessments->hasPages())
            <div class="pagination-wrap">{{ $assessments->links() }}</div>
        @endif
    </section>
@endsection
