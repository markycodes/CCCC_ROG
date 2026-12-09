@extends('layouts.app')

@section('title', $isAdmin ? 'Teacher accounts' : 'Teacher oversight')
@section('eyebrow', $isAdmin ? 'Teachers' : 'Teacher records')

@section('content')
    {{-- Present role-specific context and expose account creation only to admins. --}}
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">{{ $isAdmin ? 'ADMINISTRATION' : ($isProgramHead ? 'PROGRAM HEAD' : ($isDean ? 'DEAN' : ($isMis ? 'MIS' : 'REGISTRAR'))) }}</span>
            <h1>{{ $isAdmin ? 'Teacher accounts' : 'Teacher oversight' }}</h1>
            <p class="muted">
                @if ($isAdmin)
                    Create accounts and review teacher records.
                @elseif ($isProgramHead)
                    Monitor teachers assigned to you. All records are read only.
                @elseif ($isMis)
                    Review teacher records read only and complete final grade approvals.
                @elseif ($isDean)
                    Review teacher records read only and complete first-stage grade approvals.
                @else
                    Review records across all teacher accounts. All records are read only.
                @endif
            </p>
        </div>
        @if ($isAdmin)
            <button type="button" class="button button-dark" data-open-modal="create-teacher-account" aria-controls="create-teacher-account" aria-haspopup="dialog"><span class="button-plus">＋</span> Create account</button>
        @endif
    </section>

    @if ($isAdmin)
        {{-- Keep the account form in a modal and reopen it after validation or a create request. --}}
        <dialog class="app-modal modal-wide" id="create-teacher-account" aria-labelledby="teacher-modal-title" @if (request()->boolean('create') || $errors->any()) data-auto-open @endif>
            <div class="modal-header">
                <div><span class="eyebrow">ACCOUNT MANAGEMENT</span><h2 id="teacher-modal-title">Create an account</h2><p class="muted">Choose a role and enter the account details.</p></div>
                <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
            </div>
            <div class="modal-content">
                @include('partials.modal-errors')
                @include('admin.teachers._create-form')
            </div>
        </dialog>

        {{-- Summarize the admin-managed accounts above the teacher directory. --}}
        <section class="admin-stat-grid">
            <article class="admin-stat-card"><span class="admin-stat-mark icon-lilac">T</span><div><small>TEACHERS</small><strong>{{ $teacherCount }}</strong><span>Teacher workspaces</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-mint">P</span><div><small>PROGRAM HEADS</small><strong>{{ $programHeads->count() }}</strong><span>Read-only teacher monitors</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-blue">R</span><div><small>REGISTRARS</small><strong>{{ $registrars->count() }}</strong><span>Read-only access to all teachers</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-amber">D</span><div><small>DEANS</small><strong>{{ $deans->count() }}</strong><span>First-stage grade approvers</span></div></article>
            <article class="admin-stat-card"><span class="admin-stat-mark icon-lilac">M</span><div><small>MIS</small><strong>{{ $misAccounts->count() }}</strong><span>Read-only + final approvals</span></div></article>
        </section>
    @endif

    {{-- Search and browse the teacher records visible to the current role. --}}
    <section class="panel admin-teacher-list">
        <div class="panel-toolbar">
            <div><strong class="panel-title">{{ $isAdmin ? 'Teacher directory' : ($isProgramHead ? 'Your assigned teachers' : 'All teachers') }}</strong><span class="record-count">{{ $teachers->total() }} matching {{ \Illuminate\Support\Str::plural('account', $teachers->total()) }}</span></div>
            <form method="GET" action="{{ route($directoryRoute) }}" class="search-form">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search teachers or courses" aria-label="Search teachers or courses">
                @if ($search !== '')<a href="{{ route($directoryRoute) }}" class="search-clear" aria-label="Clear search">×</a>@endif
            </form>
        </div>
        <div class="table-wrap">
            <table class="data-table" data-server-table>
                <thead><tr><th>TEACHER</th><th>PROGRAM HEAD</th><th>COURSES</th><th>SECTIONS</th><th>STUDENTS</th><th>ASSESSMENTS</th><th>ATTENDANCE</th><th></th></tr></thead>
                <tbody>
                @forelse ($teachers as $teacher)
                    {{-- Show each teacher's course totals and link to their scoped records. --}}
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($teacher->name, 0, 2)) }}</span><span><strong>{{ $teacher->name }}</strong><small>{{ $teacher->email }}</small></span></div></td>
                        <td>{{ $teacher->programHead?->name ?? 'Unassigned' }}</td>
                        <td>{{ $teacher->courses->pluck('course_code')->join(', ') ?: 'No class assigned' }}</td>
                        <td>{{ $teacher->courses->pluck('section')->join(', ') ?: '—' }}</td>
                        <td>{{ $teacher->courses->sum('students_count') ?: '—' }}</td>
                        <td>{{ $teacher->courses->sum('assessments_count') ?: '—' }}</td>
                        <td>{{ $teacher->courses->sum('attendance_sessions_count') ?: '—' }}</td>
                        <td><a class="button button-small button-light" href="{{ route($showRoute, $teacher) }}">View records <span>→</span></a></td>
                    </tr>
                @empty
                    {{-- Explain whether the directory is empty because of search or access scope. --}}
                    <tr><td class="empty-state" colspan="8">
                        @if ($search !== '')
                            No teachers match your search.
                        @elseif ($isProgramHead)
                            No teachers have been assigned to you yet.
                        @else
                            No teacher accounts yet. Create an account and assign a class to get started.
                        @endif
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{-- Render pagination only when the directory has multiple pages. --}}
        @if ($teachers->hasPages())<div class="pagination-wrap">{{ $teachers->links() }}</div>@endif
    </section>

    @if ($isAdmin)
        {{-- List read-only oversight accounts separately from teacher workspaces. --}}
        <section class="panel admin-record-panel">
            <div class="panel-toolbar">
                <div><strong class="panel-title">Oversight and approval accounts</strong><span class="record-count">Role access summary</span></div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>ACCOUNT</th><th>ROLE</th><th>TEACHERS ASSIGNED</th></tr></thead>
                    <tbody>
                    @forelse ($programHeads as $programHead)
                        {{-- Program heads are scoped to the teachers assigned to them. --}}
                        <tr><td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($programHead->name, 0, 2)) }}</span><span><strong>{{ $programHead->name }}</strong><small>{{ $programHead->email }}</small></span></div></td><td>Program head</td><td>{{ $programHead->managed_teachers_count }}</td></tr>
                    @empty
                    @endforelse
                    {{-- Registrars can review records across all teacher accounts. --}}
                    @foreach ($registrars as $registrar)
                        <tr><td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($registrar->name, 0, 2)) }}</span><span><strong>{{ $registrar->name }}</strong><small>{{ $registrar->email }}</small></span></div></td><td>Registrar</td><td>All teachers</td></tr>
                    @endforeach
                    @foreach ($deans as $dean)
                        <tr><td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($dean->name, 0, 2)) }}</span><span><strong>{{ $dean->name }}</strong><small>{{ $dean->email }}</small></span></div></td><td>Dean</td><td>Grade approval queue</td></tr>
                    @endforeach
                    @foreach ($misAccounts as $misAccount)
                        <tr><td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($misAccount->name, 0, 2)) }}</span><span><strong>{{ $misAccount->name }}</strong><small>{{ $misAccount->email }}</small></span></div></td><td>MIS</td><td>All teachers + final approvals</td></tr>
                    @endforeach
                    @if ($programHeads->isEmpty() && $registrars->isEmpty() && $deans->isEmpty() && $misAccounts->isEmpty())
                        <tr><td class="empty-state" colspan="3">No oversight or approval accounts yet. Create one using the account button.</td></tr>
                    @endif
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Alert admins when imported course data still needs a teacher assignment. --}}
        @if ($unassignedCourses->isNotEmpty())
            <div class="admin-hint"><span class="info-mark">i</span><span><strong>Imported class data is waiting to be assigned.</strong> Create a teacher account and select the existing workbook course so its students, scores, and attendance stay together.</span></div>
        @endif
    @endif
@endsection
