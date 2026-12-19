<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Overview') · {{ config('app.name') }}</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (request()->routeIs('registrar.gwa.*'))
        <link rel="stylesheet" href="{{ asset('css/student-checklist.css') }}?v={{ filemtime(public_path('css/student-checklist.css')) }}">
    @endif
</head>
<body>
    @php
        $teacherCourses = $teacherCourses ?? collect();
        $activeCourse = $activeCourse ?? null;
    @endphp
    <div class="app-shell">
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
            <div class="sidebar-label">
                @if (auth()->user()->isAdmin()) Administration
                @elseif (auth()->user()->isProgramHead()) Program head
                @elseif (auth()->user()->isRegistrar()) Registrar
                @elseif (auth()->user()->isDean()) Dean
                @elseif (auth()->user()->isMis()) MIS
                @else Workspace
                @endif
            </div>
            <nav class="side-nav" aria-label="Main navigation">
                @if (auth()->user()->isAdmin())
                    <div class="sidebar-group">
                        <div class="sidebar-group-label">Workspace</div>
                        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" aria-label="Dashboard" data-tooltip="Dashboard" data-tour="dashboard">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="5" rx="1.5"/><rect x="13.5" y="10.5" width="7" height="10" rx="1.5"/><rect x="3.5" y="12.5" width="7" height="8" rx="1.5"/></svg>
                            <span>Dashboard</span>
                        </a>
                    </div>
                    <div class="sidebar-group">
                        <div class="sidebar-group-label">Management</div>
                        <a class="nav-link {{ request()->routeIs('admin.teachers.index', 'admin.teachers.show') && !request()->boolean('create') ? 'active' : '' }}" href="{{ route('admin.teachers.index') }}" aria-label="Teachers" data-tooltip="Teachers" data-tour="teacher-records">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg>
                            <span>Teachers</span>
                        </a>
                        <a class="nav-link {{ request()->boolean('create') ? 'active' : '' }}" href="{{ route('admin.teachers.index', ['create' => 1]) }}" aria-label="Create account" data-tooltip="Create account" data-tour="create-account">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            <span>Create account</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('activity.*') ? 'active' : '' }}" href="{{ route('activity.index') }}" aria-label="Activity log" data-tooltip="Activity log">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4.5h14A1.5 1.5 0 0 1 20.5 6v14H5A1.5 1.5 0 0 1 3.5 18.5V6A1.5 1.5 0 0 1 5 4.5z"/><path d="M8 9h8M8 12.5h8M8 16h4"/></svg>
                            <span>Activity log</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.workbook.*') ? 'active' : '' }}" href="{{ route('admin.workbook.index') }}" aria-label="Workbook sheets" data-tooltip="Workbook sheets" data-tour="workbook">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 9h16M9 4v16M15 4v16"/></svg>
                            <span>Workbook sheets</span>
                        </a>
                    </div>
                @elseif (auth()->user()->isDean() || auth()->user()->isProgramHead() || auth()->user()->isRegistrar() || auth()->user()->isMis())
                    <div class="sidebar-group">
                        <div class="sidebar-group-label">Workspace</div>
                        <a class="nav-link {{ request()->routeIs('oversight.dashboard') ? 'active' : '' }}" href="{{ route('oversight.dashboard') }}" aria-label="Dashboard" data-tooltip="Dashboard" data-tour="dashboard">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="5" rx="1.5"/><rect x="13.5" y="10.5" width="7" height="10" rx="1.5"/><rect x="3.5" y="12.5" width="7" height="8" rx="1.5"/></svg>
                            <span>Dashboard</span>
                        </a>
                    </div>
                    <div class="sidebar-group">
                        <div class="sidebar-group-label">Review</div>
                        <a class="nav-link {{ request()->routeIs('oversight.teachers.*') ? 'active' : '' }}" href="{{ route('oversight.teachers.index') }}" aria-label="Teacher records" data-tooltip="Teacher records" data-tour="teacher-records">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg>
                            <span>Teacher records</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('oversight.workbook.*') ? 'active' : '' }}" href="{{ route('oversight.workbook.index') }}" aria-label="Workbook sheets" data-tooltip="Workbook sheets" data-tour="workbook">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 9h16M9 4v16M15 4v16"/></svg>
                            <span>Workbook sheets</span>
                        </a>
                    </div>
                    @if (auth()->user()->isRegistrar() || auth()->user()->isDean() || auth()->user()->isMis())
                        <div class="sidebar-group">
                            <div class="sidebar-group-label">Administration</div>
                            @if (auth()->user()->isRegistrar())
                                <a class="nav-link {{ request()->routeIs('registrar.checklist.*', 'registrar.prospectus.*') ? 'active' : '' }}" href="{{ route('registrar.checklist.index') }}" aria-label="Student checklist" data-tooltip="Student checklist">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3.5" width="16" height="17" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/></svg>
                                    <span>Student checklist</span>
                                </a>
                                <a class="nav-link {{ request()->routeIs('registrar.gwa.*') ? 'active' : '' }}" href="{{ route('registrar.gwa.index') }}" aria-label="Compute GWA" data-tooltip="Compute GWA">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19.5h14M7 16V9m5 7V4.5m5 11.5v-4"/><path d="m5 7 5-3 5 5 4-3"/></svg>
                                    <span>Compute GWA</span>
                                </a>
                            @endif
                            <a class="nav-link {{ request()->routeIs('activity.*') ? 'active' : '' }}" href="{{ route('activity.index') }}" aria-label="Activity log" data-tooltip="Activity log">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4.5h14A1.5 1.5 0 0 1 20.5 6v14H5A1.5 1.5 0 0 1 3.5 18.5V6A1.5 1.5 0 0 1 5 4.5z"/><path d="M8 9h8M8 12.5h8M8 16h4"/></svg>
                                <span>Activity log</span>
                            </a>
                            @if (auth()->user()->isDean() || auth()->user()->isMis())
                                <a class="nav-link {{ request()->routeIs('approvals.*') ? 'active' : '' }}" href="{{ route('approvals.index') }}" aria-label="Grade approvals" data-tooltip="Grade approvals">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h8l4 4V20a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20V5a1.5 1.5 0 0 1 1.5-1.5z"/><path d="M14.5 3.8V8H19M8.5 12h7M8.5 16h4"/></svg>
                                    <span>Grade approvals</span>
                                </a>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="sidebar-group">
                        <div class="sidebar-group-label">Classroom</div>
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" aria-label="Overview" data-tooltip="Overview" data-tour="dashboard">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="5" rx="1.5"/><rect x="13.5" y="10.5" width="7" height="10" rx="1.5"/><rect x="3.5" y="12.5" width="7" height="8" rx="1.5"/></svg>
                            <span>Overview</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('students.*') ? 'active' : '' }}" href="{{ route('students.index') }}" aria-label="Students" data-tooltip="Students" data-tour="students">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg>
                            <span>Students</span>
                            <span class="nav-count">{{ $activeCourse?->students_count ?? 0 }}</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}" href="{{ route('attendance.index') }}" aria-label="Attendance" data-tooltip="Attendance" data-tour="attendance">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h3M8 16.5h3M14 13h2.5"/></svg>
                            <span>Attendance</span>
                        </a>
                    </div>
                    <div class="sidebar-group">
                        <div class="sidebar-group-label">Assessments</div>
                        <a class="nav-link {{ request()->routeIs('assessments.index', 'assessments.edit') ? 'active' : '' }}" href="{{ route('assessments.index') }}" aria-label="Assessments" data-tooltip="Assessments" data-tour="assessments">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h8l4 4V20a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20V5a1.5 1.5 0 0 1 1.5-1.5z"/><path d="M14.5 3.8V8H19M8.5 12h7M8.5 16h7"/></svg>
                            <span>Assessments</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('past-assessments.*') ? 'active' : '' }}" href="{{ route('past-assessments.index') }}" aria-label="Past assessments" data-tooltip="Past assessments" data-tour="past-assessments">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5h16M6 3.5h12v17H6zM9 9h6M9 13h6M9 17h3"/></svg>
                            <span>Past assessments</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('grades.*') ? 'active' : '' }}" href="{{ route('grades.index') }}" aria-label="Grade report" data-tooltip="Grade report" data-tour="grades">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V11M10 20V5M16 20v-8M22 20V8"/><path d="M2.5 20.5h21"/></svg>
                            <span>Grade report</span>
                        </a>
                    </div>
                    <div class="sidebar-group">
                        <div class="sidebar-group-label">Tools</div>
                        <a class="nav-link {{ request()->routeIs('workbook.*') ? 'active' : '' }}" href="{{ route('workbook.index') }}" aria-label="Workbook sheets" data-tooltip="Workbook sheets" data-tour="workbook">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 9h16M9 4v16M15 4v16"/></svg>
                            <span>Workbook sheets</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}" href="{{ route('courses.index') }}" aria-label="My courses" data-tooltip="My courses" data-tour="courses">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M4 5.5v16M8 7h8M8 11h8"/></svg>
                            <span>My class</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}" aria-label="My account" data-tooltip="My account">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            <span>My account</span>
                        </a>
                    </div>
                @endif
            </nav>
            @if (auth()->user()->isAdmin())
            <div class="sidebar-course">
                <div class="course-indicator"><span></span> ADMINISTRATOR</div>
                <strong>Teacher oversight</strong>
                <span>Create teacher accounts and review class records.</span>
                <div class="course-line"></div>
                <span>Read-only access to teacher gradebooks.</span>
            </div>
            @elseif (auth()->user()->isProgramHead())
            <div class="sidebar-course">
                <div class="course-indicator"><span></span> PROGRAM HEAD</div>
                <strong>Assigned teachers</strong>
                <span>Review records for teachers assigned to you.</span>
                <div class="course-line"></div>
                <span>All teacher records are read only.</span>
            </div>
            @elseif (auth()->user()->isRegistrar())
            <div class="sidebar-course">
                <div class="course-indicator"><span></span> REGISTRAR</div>
                <strong>Teacher records</strong>
                <span>Review records across all teacher accounts.</span>
                <div class="course-line"></div>
                <span>All teacher records are read only.</span>
            </div>
            @elseif (auth()->user()->isDean())
            <div class="sidebar-course">
                <div class="course-indicator"><span></span> DEAN</div>
                <strong>Grade approvals</strong>
                <span>Review teacher records and grade changes.</span>
                <div class="course-line"></div>
                <span>Teacher records are read only.</span>
            </div>
            @elseif (auth()->user()->isMis())
            <div class="sidebar-course">
                <div class="course-indicator"><span></span> MIS</div>
                <strong>Grade approvals</strong>
                <span>Complete final review of change requests.</span>
                <div class="course-line"></div>
                <span>Teacher records are read only.</span>
            </div>
            @else
            <div class="sidebar-course" data-tour="course-context">
                @if ($activeCourse)
                    <div class="course-indicator"><span></span> CURRENT CLASS</div>
                    <strong>{{ $activeCourse->course_code }}</strong>
                    <span>{{ $activeCourse->section }} · {{ $activeCourse->credits }} credits</span>
                    <div class="course-line"></div>
                    <span>{{ $activeCourse->course_title }}</span>
                @else
                    <div class="course-indicator"><span></span> NO CLASS SELECTED</div>
                    <strong>Set up a course</strong>
                    <span>Add a class to open your gradebook.</span>
                @endif
            </div>
            @endif
            <div class="sidebar-bottom">
                @if (auth()->user()->isTeacher() || auth()->user()->isProgramHead())
                <div class="sidebar-guides" role="group" aria-label="Tutorials">
                    <button class="workflow-tour-help" type="button" data-tour-replay aria-label="Replay the quick-start tour" title="Replay the quick-start tour" aria-controls="workflow-tour" aria-haspopup="dialog" aria-expanded="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5 14.4 9l5.6 1-4.2 3.8 1.1 5.7L12 16.7l-4.9 2.8 1.1-5.7L4 10l5.6-1z"/><path d="M19 3v3M20.5 4.5h-3"/></svg>
                        <span>Take the tour</span>
                    </button>
                    <button class="workflow-tour-help workflow-tour-help-page" type="button" data-page-tour-replay aria-label="Replay the tutorial for this page" title="Replay the tutorial for this page" aria-controls="workflow-tour" aria-haspopup="dialog" aria-expanded="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.7 9a2.4 2.4 0 1 1 4.3 1.5c-1.1 1.2-2 1.5-2 3M12 17.5h.01"/></svg>
                        <span>This page</span>
                    </button>
                </div>
                @endif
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
        <div class="mobile-scrim" data-close-menu></div>
        <main class="main-shell">
            <header class="topbar">
                <button class="icon-button menu-button" type="button" data-toggle-menu aria-label="Open menu">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="breadcrumb"><span>{{ auth()->user()->isAdmin() ? 'Administration' : (auth()->user()->isProgramHead() || auth()->user()->isRegistrar() || auth()->user()->isMis() || (auth()->user()->isDean() && !request()->routeIs('approvals.*')) ? 'Read-only oversight' : (auth()->user()->isDean() ? 'Grade approval' : 'Course workspace')) }}</span><span class="crumb-divider">/</span><strong>@yield('eyebrow', 'Overview')</strong></div>
                <div class="topbar-right">
                    <div class="notification-bell" data-notification-bell>
                        <button
                            class="icon-button notification-toggle"
                            type="button"
                            aria-label="Notifications, {{ $unreadNotificationCount }} unread"
                            aria-expanded="false"
                            aria-controls="notification-panel"
                            aria-haspopup="true"
                            data-notification-toggle
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                            @if ($unreadNotificationCount > 0)
                                <span class="notification-badge" aria-hidden="true">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                            @endif
                        </button>
                        <section class="notification-panel" id="notification-panel" aria-label="Notifications" data-notification-panel hidden>
                            <div class="notification-panel-heading">
                                <div><strong>Notifications</strong><span>{{ $unreadNotificationCount }} unread</span></div>
                                @if ($unreadNotificationCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button class="notification-mark-all" type="submit">Mark all read</button>
                                    </form>
                                @endif
                            </div>
                            <div class="notification-list">
                                @forelse ($headerNotifications as $headerNotification)
                                    <a class="notification-item {{ $headerNotification->read_at === null ? 'unread' : '' }}" href="{{ route('notifications.open', $headerNotification->id) }}">
                                        <span class="notification-item-heading">
                                            <strong>{{ $headerNotification->data['title'] ?? 'Transaction update' }}</strong>
                                            <time datetime="{{ $headerNotification->created_at->toIso8601String() }}">{{ $headerNotification->created_at->diffForHumans() }}</time>
                                        </span>
                                        <span class="notification-item-message">{{ $headerNotification->data['message'] ?? '' }}</span>
                                    </a>
                                @empty
                                    <p class="notification-empty">No notifications yet.</p>
                                @endforelse
                            </div>
                        </section>
                    </div>
                    @if (count(auth()->user()->assignedRoles()) > 1)
                        <form class="role-switcher-form" method="POST" action="{{ route('active-role.update') }}">
                            @csrf
                            <label class="sr-only" for="active-role">Switch account role</label>
                            <select class="select-input" id="active-role" name="role" aria-label="Active role" onchange="this.form.submit()">
                                @foreach (auth()->user()->assignedRoles() as $assignedRole)
                                    <option value="{{ $assignedRole }}" @selected(auth()->user()->activeRole() === $assignedRole)>{{ auth()->user()->roleLabel($assignedRole) }}</option>
                                @endforeach
                            </select>
                            <button class="button button-small button-light" type="submit">Switch role</button>
                        </form>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <span class="semester-badge"><span></span>Admin workspace</span>
                    @elseif (auth()->user()->isDean())
                        <span class="semester-badge"><span></span>Dean · Approvals</span>
                    @elseif (auth()->user()->isProgramHead() || auth()->user()->isRegistrar() || auth()->user()->isMis())
                        <span class="semester-badge"><span></span>{{ auth()->user()->isProgramHead() ? 'Program head · Read only' : (auth()->user()->isMis() ? 'MIS · Read only' : 'Registrar · Read only') }}</span>
                    @elseif ($teacherCourses->isNotEmpty())
                        <form class="flex min-w-0 items-center gap-1.5" method="POST" action="{{ route('courses.activate') }}" data-tour="active-course">
                            @csrf
                            <label class="sr-only" for="active-course">Switch active course</label>
                            <select class="select-input w-[min(213px,52vw)] min-w-0 max-[600px]:w-[min(190px,calc(100vw-150px))]" id="active-course" name="course_id" aria-label="Active class">
                                @foreach ($teacherCourses as $teacherCourse)
                                    <option value="{{ $teacherCourse->id }}" @selected($activeCourse?->id === $teacherCourse->id)>{{ $teacherCourse->course_code }} · {{ $teacherCourse->section }}</option>
                                @endforeach
                            </select>
                            <button class="button button-small button-light shrink-0" type="submit">Switch</button>
                        </form>
                    @else
                        <span class="semester-badge"><span></span>No active class</span>
                    @endif
                    <div class="profile-menu" data-profile-menu>
                        <button
                            class="profile-menu-toggle"
                            type="button"
                            aria-label="Open account menu for {{ auth()->user()->name }}"
                            title="Open account menu"
                            aria-expanded="false"
                            aria-controls="profile-menu-panel"
                            aria-haspopup="true"
                            data-profile-menu-toggle
                        >
                            <x-user-avatar :user="auth()->user()" class="topbar-avatar" />
                            <span class="profile-menu-name">{{ auth()->user()->name }}</span>
                            <svg class="profile-menu-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <section class="profile-menu-panel" id="profile-menu-panel" aria-label="Account menu" data-profile-menu-panel hidden>
                            <div class="profile-menu-heading">
                                <x-user-avatar :user="auth()->user()" class="profile-menu-avatar" />
                                <div>
                                    <strong>{{ auth()->user()->name }}</strong>
                                    <span>{{ auth()->user()->email }}</span>
                                    <small>{{ auth()->user()->roleLabel(auth()->user()->activeRole()) }}</small>
                                </div>
                            </div>
                            <a class="profile-menu-item" href="{{ route('profile.edit') }}">My account</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="profile-menu-item" type="submit">Log out</button>
                            </form>
                        </section>
                    </div>
                </div>
            </header>
            <div class="page-content">
                @if (session('success'))
                    <x-alert variant="success" title="Success" role="status" class="flash-message success" dismissible>
                        {{ session('success') }}
                    </x-alert>
                @endif
                @if ($errors->any())
                    <x-alert variant="destructive" title="Please review the form." role="alert" class="flash-message error" dismissible>
                        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </x-alert>
                @endif
                @yield('content')
            </div>
            <footer class="page-footer"><span>{{ config('app.name') }}</span><span>
                @if (auth()->user()->isAdmin()) Administrator workspace
                @elseif (auth()->user()->isProgramHead()) Program head · Read-only oversight
                @elseif (auth()->user()->isRegistrar()) Registrar · Read-only oversight
                @elseif (auth()->user()->isDean()) Dean · Grade approvals
                @elseif (auth()->user()->isMis()) MIS · Read-only oversight
                @else {{ $activeCourse ? $activeCourse->course_code.' · '.$activeCourse->section : 'No active class' }}
                @endif
            </span></footer>
        </main>
    </div>
    @if (auth()->user()->isTeacher() || auth()->user()->isProgramHead())
        @include('partials.workflow-guide')
    @endif
    <x-alert-dialog />
</body>
</html>
