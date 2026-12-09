@extends('layouts.app')

@section('title', 'Activity log')
@section('eyebrow', 'Activity log')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">{{ $isAdmin ? 'SYSTEM HISTORY' : 'GRADE AND PROFILE HISTORY' }}</span>
            <h1>Activity log</h1>
            <p class="muted">
                @if ($isAdmin)
                    Review successful changes across accounts, courses, attendance, and gradebooks.
                @else
                    Review grade and profile activity. Passwords and private field values are never shown.
                @endif
            </p>
        </div>
    </section>

    <section class="panel activity-log-panel">
        <div class="panel-toolbar activity-log-toolbar">
            <div>
                <strong class="panel-title">Recent activity</strong>
                <span class="record-count">{{ $activities->total() }} recorded {{ \Illuminate\Support\Str::plural('event', $activities->total()) }}</span>
            </div>
            <form method="GET" action="{{ route('activity.index') }}" class="search-form activity-log-search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search activity" aria-label="Search activity log">
                @if ($search !== '')
                    <a href="{{ route('activity.index') }}" class="search-clear" aria-label="Clear search">×</a>
                @endif
            </form>
        </div>
        <div class="table-wrap">
            <table class="data-table activity-log-table" data-server-table>
                <thead>
                    <tr><th scope="col">ACTOR</th><th scope="col">ACTIVITY</th><th scope="col">CATEGORY</th><th scope="col">WHEN</th></tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td>
                                <div class="activity-log-actor">
                                    <span class="activity-log-avatar" aria-hidden="true">{{ strtoupper(substr($activity->actor_name, 0, 1)) }}</span>
                                    <span class="activity-log-actor-copy">
                                        <strong>{{ $activity->actor_name }}</strong>
                                        <span>{{ \Illuminate\Support\Str::headline($activity->actor_role) }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="activity-log-description">
                                <span>{{ $activity->description }}</span>
                                @if (count($activity->student_names ?? []) === 1)
                                    <span class="activity-log-students">Student: {{ $activity->student_names[0] }}</span>
                                @elseif (count($activity->student_names ?? []) > 1)
                                    <details class="activity-log-students">
                                        <summary>{{ count($activity->student_names) }} students involved</summary>
                                        <ul class="activity-log-student-list">
                                            @foreach ($activity->student_names as $studentName)
                                                <li>{{ $studentName }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </td>
                            <td>
                                <span @class([
                                    'activity-log-category',
                                    'activity-log-category-grades' => $activity->category === \App\Models\ActivityLog::CATEGORY_GRADES,
                                    'activity-log-category-profile' => $activity->category === \App\Models\ActivityLog::CATEGORY_PROFILE,
                                    'activity-log-category-records' => $activity->category === \App\Models\ActivityLog::CATEGORY_RECORDS,
                                ])>{{ \Illuminate\Support\Str::headline($activity->category) }}</span>
                            </td>
                            <td><time class="activity-log-time" datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->format('M j, Y · g:i A') }}">{{ $activity->created_at->diffForHumans() }}</time></td>
                        </tr>
                    @empty
                        <tr><td class="empty-state activity-log-empty" colspan="4">No activity has been recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($activities->hasPages())
            <div class="pagination-wrap">{{ $activities->links() }}</div>
        @endif
    </section>
@endsection
