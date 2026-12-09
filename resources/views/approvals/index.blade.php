@extends('layouts.app')

@section('title', 'Grade approvals')
@section('eyebrow', 'Grade approvals')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">{{ $isDean ? 'DEAN REVIEW' : 'MIS FINAL REVIEW' }}</span>
            <h1>Grade change approvals</h1>
            <p class="muted">{{ $isDean ? 'Review teacher requests before they reach MIS.' : 'Give final approval after a Dean has reviewed the request.' }}</p>
        </div>
    </section>

    @forelse ($requests as $gradeChangeRequest)
        <section class="panel admin-form-section">
            <div class="panel-heading">
                <div>
                    <span class="eyebrow">{{ $isDean ? 'AWAITING DEAN' : 'AWAITING MIS' }}</span>
                    <h2>{{ $gradeChangeRequest->course->course_code }} · {{ $gradeChangeRequest->course->section }}</h2>
                    <p class="muted">{{ $gradeChangeRequest->course->course_title }} · Teacher: {{ $gradeChangeRequest->course->teacher?->name ?? 'Unassigned' }}</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>STUDENT ID</th><th>STUDENT</th></tr></thead>
                    <tbody>
                    @foreach ($gradeChangeRequest->students as $student)
                        <tr><td class="mono">{{ $student->student_number }}</td><td>{{ $student->last_name }}, {{ $student->first_name }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if (! $isDean && $gradeChangeRequest->deanApprover)
                <p class="muted">Dean approval: {{ $gradeChangeRequest->deanApprover->name }} · {{ $gradeChangeRequest->dean_approved_at?->format('M j, Y g:i A') }}</p>
            @endif
            <div class="table-actions">
                @if ($isDean)
                    <form method="POST" action="{{ route('approvals.dean.approve', $gradeChangeRequest) }}">
                        @csrf
                        <button class="button button-primary" type="submit" data-confirm-action>Approve and send to MIS</button>
                    </form>
                    <form method="POST" action="{{ route('approvals.dean.reject', $gradeChangeRequest) }}">
                        @csrf
                        <button class="button button-light" type="submit" data-confirm-action>Reject request</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('approvals.mis.approve', $gradeChangeRequest) }}">
                        @csrf
                        <button class="button button-primary" type="submit" data-confirm-action>Give final approval</button>
                    </form>
                    <form method="POST" action="{{ route('approvals.mis.reject', $gradeChangeRequest) }}">
                        @csrf
                        <button class="button button-light" type="submit" data-confirm-action>Reject request</button>
                    </form>
                @endif
            </div>
        </section>
    @empty
        <section class="panel empty-state roomy-empty">
            {{ $isDean ? 'No grade change requests are waiting for Dean review.' : 'No grade change requests are waiting for MIS final review.' }}
        </section>
    @endforelse

    @if ($requests->hasPages())
        <div class="pagination-wrap">{{ $requests->links() }}</div>
    @endif
@endsection
