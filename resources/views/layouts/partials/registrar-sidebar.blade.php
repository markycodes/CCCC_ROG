<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand-row">
        <a class="brand" href="{{ route(auth()->user()->homeRouteName()) }}" aria-label="{{ config('app.name') }} home" title="{{ config('app.name') }}">
            <span class="brand-mark"><img class="brand-logo" src="{{ asset('assets/img/cccc.png') }}" alt=""></span>
            <span class="brand-copy"><strong>{{ config('app.name') }}</strong><small>CATBALOGAN CITY COMMUNITY COLLEGE</small></span>
        </a>
        <button class="sidebar-collapse-button" type="button" data-toggle-sidebar aria-controls="sidebar" aria-pressed="false" aria-label="Collapse sidebar" title="Collapse sidebar">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg>
        </button>
    </div>
    <div class="sidebar-label">Registrar</div>
    <nav class="side-nav" aria-label="Main navigation">
        <details class="sidebar-group" open>
            <summary class="sidebar-group-label">Workspace</summary>
            <a class="nav-link {{ request()->routeIs('oversight.dashboard') ? 'active' : '' }}" href="{{ route('oversight.dashboard') }}" aria-label="Dashboard" data-tooltip="Dashboard" data-tour="dashboard">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="5" rx="1.5"/><rect x="13.5" y="10.5" width="7" height="10" rx="1.5"/><rect x="3.5" y="12.5" width="7" height="8" rx="1.5"/></svg>
                <span>Dashboard</span>
            </a>
            <a class="nav-link {{ request()->routeIs('registrar.checklist.*', 'registrar.prospectus.*') ? 'active' : '' }}" href="{{ route('registrar.checklist.index') }}" aria-label="Student checklist" data-tooltip="Student checklist">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3.5" width="16" height="17" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/></svg>
                <span>Student checklist</span>
            </a>
            <a class="nav-link {{ request()->routeIs('oversight.teachers.*') ? 'active' : '' }}" href="{{ route('oversight.teachers.index') }}" aria-label="Teacher records" data-tooltip="Teacher records" data-tour="teacher-records">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg>
                <span>Teacher records</span>
            </a>
        </details>
        <details class="sidebar-group" open>
            <summary class="sidebar-group-label">Assessments</summary>
            <a class="nav-link {{ request()->routeIs('registrar.gwa.*') ? 'active' : '' }}" href="{{ route('registrar.gwa.index') }}" aria-label="Compute GWA" data-tooltip="Compute GWA">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19.5h14M7 16V9m5 7V4.5m5 11.5v-4"/><path d="m5 7 5-3 5 5 4-3"/></svg>
                <span>Compute GWA</span>
            </a>
        </details>
        <details class="sidebar-group" open>
            <summary class="sidebar-group-label">Tools</summary>
            <a class="nav-link {{ request()->routeIs('oversight.workbook.*') ? 'active' : '' }}" href="{{ route('oversight.workbook.index') }}" aria-label="Workbook sheets" data-tooltip="Workbook sheets" data-tour="workbook">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 9h16M9 4v16M15 4v16"/></svg>
                <span>Workbook sheets</span>
            </a>
            <a class="nav-link {{ request()->routeIs('activity.*') ? 'active' : '' }}" href="{{ route('activity.index') }}" aria-label="Activity log" data-tooltip="Activity log">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4.5h14A1.5 1.5 0 0 1 20.5 6v14H5A1.5 1.5 0 0 1 3.5 18.5V6A1.5 1.5 0 0 1 5 4.5z"/><path d="M8 9h8M8 12.5h8M8 16h4"/></svg>
                <span>Activity log</span>
            </a>
        </details>
    </nav>
    <div class="sidebar-course">
        <div class="course-indicator"><span></span> REGISTRAR</div>
        <strong>Teacher records</strong>
        <span>Review records across all teacher accounts.</span>
        <div class="course-line"></div>
        <span>All teacher records are read only.</span>
    </div>
    <div class="sidebar-bottom">
        <details class="sidebar-user-menu">
            <summary class="profile-row" aria-label="Open account menu">
                <x-user-avatar :user="auth()->user()" class="avatar" />
                <div class="profile-copy"><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->email }}</span></div>
                <svg class="sidebar-user-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6M15 6l6 6-6 6"/></svg>
            </summary>
            <div class="sidebar-user-panel">
                <div class="sidebar-user-heading">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->email }}</span>
                </div>
                <a class="sidebar-user-action" href="{{ route('profile.edit') }}">My account</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="sidebar-user-action" type="submit">Log out</button>
                </form>
            </div>
        </details>
    </div>
</aside>
