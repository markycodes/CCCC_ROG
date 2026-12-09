@extends('layouts.app')

@section('title', $isAdmin ? 'Administrator dashboard' : 'Oversight dashboard')
@section('eyebrow', 'Dashboard')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">{{ $isAdmin ? 'ADMINISTRATION' : ($isProgramHead ? 'PROGRAM HEAD' : ($isDean ? 'DEAN' : ($isMis ? 'MIS' : 'REGISTRAR'))) }}</span>
            <h1>Welcome, {{ $viewerName }} <span class="wave">✦</span></h1>
            <p class="muted">
                @if ($isAdmin)
                    A school-wide snapshot of accounts, classes, and gradebook activity.
                @elseif ($isProgramHead)
                    A live overview of teachers assigned to your program.
                @elseif ($isMis)
                    Read-only access to teacher records, with final grade change approvals.
                @elseif ($isDean)
                    Read-only access to teacher records, with first-stage grade approvals.
                @else
                    A read-only overview of teacher workspaces across the school.
                @endif
            </p>
        </div>
        <div class="page-heading-actions">
            @if ($isAdmin)
                <a class="button button-dark" href="{{ route('admin.teachers.index', ['create' => 1]) }}"><span class="button-plus">＋</span> Create account</a>
            @endif
            <a class="button button-light" href="{{ route($directoryRoute) }}">Teacher records <span>→</span></a>
        </div>
    </section>

    <section class="stat-grid" aria-label="Dashboard statistics">
        <article class="stat-card">
            <div class="stat-top"><span class="stat-icon icon-lilac"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg></span><span class="stat-trend">TEACHERS</span></div>
            <strong class="stat-value">{{ $teacherCount }}</strong>
            <span class="stat-label">{{ $isProgramHead ? 'Assigned teachers' : 'Teacher accounts' }}</span>
            <span class="stat-note">{{ $isProgramHead ? 'Your assigned program' : 'In your dashboard scope' }}</span>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-icon icon-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M4 5.5v16M8 7h8M8 11h8"/></svg></span><span class="stat-trend">CLASSES</span></div>
            <strong class="stat-value">{{ $courseCount }}</strong>
            <span class="stat-label">Course workspaces</span>
            <span class="stat-note">{{ $isAdmin ? 'Includes unassigned workbook courses' : 'Belonging to teachers in scope' }}</span>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-icon icon-mint"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg></span><span class="stat-trend">ROSTER</span></div>
            <strong class="stat-value">{{ $activeStudentCount }}</strong>
            <span class="stat-label">Active students</span>
            <span class="stat-note">Across visible course workspaces</span>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-icon icon-amber"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4.5h12A1.5 1.5 0 0 1 19.5 6v14L12 16l-7.5 4V6A1.5 1.5 0 0 1 6 4.5z"/><path d="M9 8h6M9 11.5h6"/></svg></span><span class="stat-trend">ASSESSMENTS</span></div>
            <strong class="stat-value">{{ $assessmentCount }}</strong>
            <span class="stat-label">Assessment items</span>
            <span class="stat-note">Defined across visible classes</span>
        </article>
    </section>

    @if ($isAdmin)
        <section class="admin-stat-grid" aria-label="Account overview">
            <article class="admin-stat-card"><span class="admin-stat-mark icon-lilac">P</span><div><small>PROGRAM HEADS</small><strong>{{ $programHeadCount }}</strong><span>Read-only program monitors</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-blue">R</span><div><small>REGISTRARS</small><strong>{{ $registrarCount }}</strong><span>Read-only school-wide access</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-amber">D</span><div><small>DEANS</small><strong>{{ $deanCount }}</strong><span>First-stage grade approvers</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-lilac">M</span><div><small>MIS</small><strong>{{ $misCount }}</strong><span>Final grade approvers</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-amber">!</span><div><small>TEACHERS WITHOUT A PROGRAM HEAD</small><strong>{{ $unassignedTeacherCount }}</strong><span>Can be assigned later</span></div></article>
        </section>
    @endif

    @if ($isAdmin && $unassignedCourseCount > 0)
        <div class="admin-hint">
            <span class="info-mark">i</span>
            <span><strong>{{ $unassignedCourseCount }} imported {{ \Illuminate\Support\Str::plural('course', $unassignedCourseCount) }} need a teacher.</strong> Create or update a teacher account to attach an existing course and keep its records together.</span>
            <a class="subtle-link" href="{{ route('admin.teachers.index', ['create' => 1]) }}">Assign a course <span>→</span></a>
        </div>
    @endif

    <section class="dashboard-grid">
        <article class="panel performance-panel">
            <div class="panel-heading">
                <div>
                    <span class="eyebrow">ACTIVITY</span>
                    <h2>Attendance sessions</h2>
                    <p class="muted">Recorded across the course workspaces visible to you.</p>
                </div>
                <a class="subtle-link" href="{{ route($directoryRoute) }}">Review records <span>→</span></a>
            </div>
            <div class="chart-summary"><strong>{{ $attendanceSessionCount }}</strong><span>sessions recorded</span></div>
            <div class="chart-footer">
                <span>{{ $isAdmin ? 'School-wide activity' : ($isProgramHead ? 'Assigned teachers only' : 'All teacher accounts') }}</span>
                <a href="{{ route($workbookRoute) }}">Open workbook sheets <span>→</span></a>
            </div>
        </article>

        <article class="panel quick-actions-panel">
            <div class="panel-heading"><div><span class="eyebrow">QUICK ACCESS</span><h2>Keep things moving</h2></div></div>
            @if ($isAdmin)
                <a class="action-card" href="{{ route('admin.teachers.index', ['create' => 1]) }}"><span class="action-icon action-lilac"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span><span><strong>Create an account</strong><small>Add a teacher, program head, or registrar</small></span><b>→</b></a>
            @endif
            <a class="action-card" href="{{ route($directoryRoute) }}"><span class="action-icon action-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg></span><span><strong>{{ $isProgramHead ? 'Review assigned teachers' : 'Open teacher records' }}</strong><small>Search courses, attendance, and scores</small></span><b>→</b></a>
            <a class="action-card" href="{{ route($workbookRoute) }}"><span class="action-icon action-mint"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 9h16M9 4v16M15 4v16"/></svg></span><span><strong>Browse workbook sheets</strong><small>Review the gradebook structure</small></span><b>→</b></a>
        </article>
    </section>

    <section class="panel admin-teacher-list">
        <div class="panel-toolbar">
            <div>
                <strong class="panel-title">{{ $isProgramHead ? 'Your assigned teachers' : 'Teacher directory' }}</strong>
                <span class="record-count">{{ $teachers->total() }} matching {{ \Illuminate\Support\Str::plural('teacher', $teachers->total()) }}</span>
            </div>
            <form method="GET" action="{{ route($isAdmin ? 'admin.dashboard' : 'oversight.dashboard') }}" class="search-form">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search teachers or courses" aria-label="Search teachers or courses">
                @if ($search !== '')
                    <a href="{{ route($isAdmin ? 'admin.dashboard' : 'oversight.dashboard') }}" class="search-clear" aria-label="Clear search">×</a>
                @endif
            </form>
        </div>
        <div class="table-wrap">
            <table class="data-table" data-server-table>
                <thead><tr><th>TEACHER</th><th>PROGRAM HEAD</th><th>COURSES</th><th>ACTIVE STUDENTS</th><th>ASSESSMENTS</th><th>ATTENDANCE</th><th></th></tr></thead>
                <tbody>
                @forelse ($teachers as $teacher)
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($teacher->name, 0, 2)) }}</span><span><strong>{{ $teacher->name }}</strong><small>{{ $teacher->email }}</small></span></div></td>
                        <td>{{ $teacher->programHead?->name ?? 'Unassigned' }}</td>
                        <td>{{ $teacher->courses->pluck('course_code')->join(', ') ?: 'No class assigned' }}</td>
                        <td>{{ $teacher->courses->sum('active_students_count') ?: '—' }}</td>
                        <td>{{ $teacher->courses->sum('assessments_count') ?: '—' }}</td>
                        <td>{{ $teacher->courses->sum('attendance_sessions_count') ?: '—' }}</td>
                        <td><a class="button button-small button-light" href="{{ route($showRoute, $teacher) }}">View records <span>→</span></a></td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="7">
                        @if ($search !== '')
                            No teachers match your search.
                        @elseif ($isProgramHead)
                            No teachers have been assigned to you yet.
                        @else
                            No teacher accounts yet. Create an account to get started.
                        @endif
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($teachers->hasPages())
            <div class="pagination-wrap">{{ $teachers->links() }}</div>
        @endif
    </section>
@endsection
