@extends('layouts.app')

@section('title', $assessment->title)
@section('eyebrow', 'Past assessments')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">{{ $assessment->course->course_code }} · {{ $assessment->course->section }}</span>
            <h1>{{ $assessment->title }}</h1>
            <p class="muted">{{ $assessment->course->course_title }} · {{ ucfirst($assessment->term) }} · {{ ucfirst(str_replace('_', ' ', $assessment->category)) }}</p>
        </div>
        <a class="button button-light" href="{{ route('past-assessments.index', $search !== '' ? ['q' => $search] : []) }}">← Past assessments</a>
    </section>
    <section class="panel admin-record-panel">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">ASSESSMENT RESULTS</span>
                <h2>Student scores</h2>
                <p class="muted">Maximum score: {{ number_format($assessment->max_score, 2) }}</p>
            </div>
            <span class="record-count">{{ $students->total() }} {{ \Illuminate\Support\Str::plural('student', $students->total()) }}</span>
        </div>
        <div class="table-wrap">
            <table class="data-table" data-server-table>
                <thead>
                    <tr><th>STUDENT</th><th>STUDENT NO.</th><th>STATUS</th><th>SCORE</th></tr>
                </thead>
                <tbody>
                @forelse ($students as $student)
                    @php($score = $student->scores->first()?->score)
                    <tr>
                        <td>
                            <div class="student-cell">
                                <span class="student-avatar">{{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}</span>
                                <span><strong>{{ $student->last_name }}, {{ $student->first_name }}</strong><small>{{ $student->middle_initial ?: 'Student' }}</small></span>
                            </div>
                        </td>
                        <td class="mono">{{ $student->student_number }}</td>
                        <td><span class="status-pill {{ $student->status === 'active' ? 'status-success' : 'status-muted' }}">{{ strtoupper($student->status) }}</span></td>
                        <td>
                            @if ($score !== null)
                                <strong>{{ number_format($score, 2) }}</strong> <span class="muted">/ {{ number_format($assessment->max_score, 2) }}</span>
                            @else
                                <span class="muted">Not graded</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">There are no students enrolled in this course.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($students->hasPages())
            <div class="pagination-wrap">{{ $students->links() }}</div>
        @endif
    </section>
@endsection
