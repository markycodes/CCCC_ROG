@extends('layouts.app')

@section('title', 'Overview')
@section('eyebrow', 'Overview')

@section('content')
    <section class="welcome-row">
        <div>
            <span class="eyebrow">YOUR CLASS AT A GLANCE</span>
            <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">✦</span></h1>
            <p class="muted">Here’s what’s happening with <strong>{{ $course['section'] }}</strong> today.</p>
        </div>
        <button class="welcome-manta" type="button" data-open-modal="manta-assistant-sheet" onclick="document.getElementById('manta-assistant-sheet')?.showModal()" aria-label="Talk with Manta" aria-controls="manta-assistant-sheet" aria-haspopup="dialog">
            <div class="manta" aria-hidden="true">
                <div class="left"><img src="{{ asset('assets/img/manta_hand.png') }}" class="hand" alt=""></div>
                <img src="{{ asset('assets/img/manta_hand.png') }}" class="hand" alt="">
                <img src="{{ asset('assets/img/manta_body.png') }}" class="body" alt="">
            </div>
            <span class="manta-assistant-label">Ask Manta</span>
        </button>
        <a class="button button-dark" href="{{ route('attendance.index', ['date' => now()->toDateString()]) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3.5v3M16 3.5v3M4 9h16M5.5 5h13A1.5 1.5 0 0 1 20 6.5v12a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-12A1.5 1.5 0 0 1 5.5 5z"/></svg>
            Take attendance
        </a>
    </section>

    <section class="course-banner">
        <div class="course-banner-mark"><img src="{{ asset('assets/img/cccc.png') }}" alt="CCCC logo"></div>
        <div class="course-banner-main">
            <div class="course-code-row"><span class="course-code">{{ $course['course_code'] }}</span><span class="status-dot"></span><span>Active course</span></div>
            <h2>{{ $course['course_title'] }}</h2>
            <div class="course-meta">
                <span><b>Section</b> {{ $course['section'] }}</span><i></i>
                <span><b>Schedule</b> {{ $course['schedule'] }}</span><i></i>
                <span><b>Room</b> {{ $course['room'] }}</span>
            </div>
        </div>
        <div class="instructor-card"><div class="avatar avatar-large">{{ strtoupper(substr($instructor, 0, 1)) }}</div><div><span>INSTRUCTOR</span><strong>{{ $instructor }}</strong><small>{{ $course->department }} · {{ $course->credits }} credits</small></div></div>
    </section>

    <section class="stat-grid" aria-label="Class statistics">
        <article class="stat-card">
            <strong class="stat-value">{{ $activeCount }}<small> / 50</small></strong><span class="stat-label">Active students</span>
            <div class="stat-progress"><span style="width: {{ min(100, ($activeCount / 50) * 100) }}%"></span></div>
            <span class="stat-note">of course capacity</span>
        </article>
        <article class="stat-card">
            <strong class="stat-value">{{ number_format($averageMidterm, 1) }}<small>%</small></strong><span class="stat-label">Midterm average</span>
            <div class="stat-progress mint-progress"><span style="width: {{ min(100, $averageMidterm) }}%"></span></div>
            <span class="stat-note">weighted assessment score</span>
        </article>
        <article class="stat-card">
            <strong class="stat-value">{{ $attendanceRate === null ? '—' : number_format($attendanceRate, 0) }}<small>{{ $attendanceRate === null ? '' : '%' }}</small></strong><span class="stat-label">Attendance rate</span>
            <div class="stat-progress blue-progress"><span style="width: {{ $attendanceRate === null ? 0 : min(100, $attendanceRate) }}%"></span></div>
            <span class="stat-note">{{ $sessionCount }} {{ \Illuminate\Support\Str::plural('session', $sessionCount) }} recorded</span>
        </article>
        <article class="stat-card">
            <strong class="stat-value">{{ $enteredScores }}<small> / {{ $scoreCapacity }}</small></strong><span class="stat-label">Scores entered</span>
            <div class="stat-progress amber-progress"><span style="width: {{ $scoreCapacity > 0 ? min(100, ($enteredScores / $scoreCapacity) * 100) : 0 }}%"></span></div>
            <span class="stat-note">{{ $assessmentsCount }} assessments · {{ $atRiskCount }} below passing</span>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel performance-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">GRADE SNAPSHOT</span><h2>Class performance</h2><p class="muted">Final grade distribution across {{ $activeCount }} active students.</p></div>
                <a class="subtle-link" href="{{ route('grades.index') }}">View grade report <span>→</span></a>
            </div>
            <div class="chart-summary"><strong>{{ $averageFinal === null ? '—' : number_format($averageFinal, 1) }}@if ($averageFinal !== null)<small>%</small>@endif</strong><span>Average final grade</span><span class="chart-summary-count">{{ $gradedActiveCount }} graded</span></div>
            <div class="grade-area-chart">
                <svg class="grade-area-svg" viewBox="0 0 640 310" role="group" aria-label="Final grade distribution chart" aria-describedby="grade-chart-description">
                    <defs>
                        <linearGradient id="grade-chart-surface-gradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="var(--grade-chart-surface-top)"></stop>
                            <stop offset="100%" stop-color="var(--grade-chart-surface-bottom)"></stop>
                        </linearGradient>
                        <linearGradient id="grade-chart-area-gradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="var(--accent-bright)" stop-opacity=".34"></stop>
                            <stop offset="100%" stop-color="var(--accent-bright)" stop-opacity=".04"></stop>
                        </linearGradient>
                        <radialGradient id="grade-chart-ambient-gradient" cx="1" cy="0" r="1">
                            <stop offset="0%" stop-color="var(--accent-bright)" stop-opacity=".13"></stop>
                            <stop offset="100%" stop-color="var(--accent-bright)" stop-opacity="0"></stop>
                        </radialGradient>
                        <filter id="grade-chart-line-glow-filter" x="-20%" y="-50%" width="140%" height="200%">
                            <feGaussianBlur stdDeviation="3"></feGaussianBlur>
                        </filter>
                    </defs>
                    <desc id="grade-chart-description">Share of graded students in each final grade band. Exact counts and percentages are listed below the chart.</desc>
                    <rect class="grade-chart-plot" x="{{ $gradeChart['plot']['left'] }}" y="{{ $gradeChart['plot']['top'] }}" width="{{ $gradeChart['plot']['right'] - $gradeChart['plot']['left'] }}" height="{{ $gradeChart['plot']['bottom'] - $gradeChart['plot']['top'] }}" rx="8"></rect>
                    <rect class="grade-chart-ambient" x="{{ $gradeChart['plot']['left'] }}" y="{{ $gradeChart['plot']['top'] }}" width="{{ $gradeChart['plot']['right'] - $gradeChart['plot']['left'] }}" height="{{ $gradeChart['plot']['bottom'] - $gradeChart['plot']['top'] }}" rx="8"></rect>
                    <path class="grade-chart-area" d="{{ $gradeChart['areaPath'] }}"></path>
                    @foreach ($gradeChart['ticks'] as $tick)
                        <line class="grade-chart-grid" x1="{{ $gradeChart['plot']['left'] }}" y1="{{ $tick['y'] }}" x2="{{ $gradeChart['plot']['right'] }}" y2="{{ $tick['y'] }}"></line>
                        <text class="grade-chart-axis-label" x="{{ $gradeChart['plot']['left'] - 12 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ $tick['label'] }}</text>
                    @endforeach
                    @foreach ($gradeChart['points'] as $point)
                        <line class="grade-chart-grid grade-chart-grid-vertical" x1="{{ $point['x'] }}" y1="{{ $gradeChart['plot']['top'] }}" x2="{{ $point['x'] }}" y2="{{ $gradeChart['plot']['bottom'] }}"></line>
                    @endforeach
                    <path class="grade-chart-line-glow" d="{{ $gradeChart['linePath'] }}"></path>
                    <path class="grade-chart-line" d="{{ $gradeChart['linePath'] }}"></path>
                    @foreach ($gradeChart['points'] as $point)
                        <g class="grade-chart-point-group" tabindex="0" role="img" aria-label="{{ $point['label'] }}: {{ $point['count'] }} {{ \Illuminate\Support\Str::plural('student', $point['count']) }}, {{ number_format($point['percent'], 1) }}%">
                            <circle class="grade-chart-point-hit-area" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="18"></circle>
                            <circle class="grade-chart-point-halo" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="10"></circle>
                            <circle class="grade-chart-point" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="5"></circle>
                            <g class="grade-chart-tooltip" transform="translate({{ $point['tooltipX'] }}, {{ $point['tooltipY'] }})" aria-hidden="true">
                                <rect width="156" height="60" rx="9"></rect>
                                <text class="grade-chart-tooltip-title" x="12" y="22">{{ $point['label'] }}</text>
                                <text class="grade-chart-tooltip-count" x="12" y="45">{{ $point['count'] }} {{ \Illuminate\Support\Str::plural('student', $point['count']) }}</text>
                                <text class="grade-chart-tooltip-percent" x="144" y="45" text-anchor="end">{{ number_format($point['percent'], 1) }}%</text>
                            </g>
                        </g>
                        <text class="grade-chart-axis-label grade-chart-band-label" x="{{ $point['x'] }}" y="280" text-anchor="middle">{{ $point['label'] }}</text>
                    @endforeach
                </svg>
                <div class="grade-chart-legend"><span aria-hidden="true"></span><span>Share of graded students</span><span class="grade-chart-legend-hint">Hover or focus a point for details</span></div>
                <div class="grade-chart-band-details" role="list" aria-label="Grade band details">
                    @foreach ($distribution as $band)
                        <div class="grade-chart-band" role="listitem">
                            <span>{{ $band['label'] }}</span>
                            <strong>{{ $band['count'] }} <small>students</small></strong>
                            <b>{{ number_format($band['percent'], 1) }}%</b>
                        </div>
                    @endforeach
                </div>
            </div>
            @if ($ungradedActiveCount > 0)
                <p class="chart-note">
                    {{ $ungradedActiveCount }} active {{ \Illuminate\Support\Str::plural('student', $ungradedActiveCount) }} {{ $ungradedActiveCount === 1 ? 'has' : 'have' }} no entered scores and {{ $ungradedActiveCount === 1 ? 'is' : 'are' }} excluded from grade-band percentages.
                </p>
            @endif
            <div class="chart-footer"><span>Grade equivalents follow the source workbook scale.</span><a href="{{ route('assessments.index') }}">Update scores <span>→</span></a></div>
        </article>

        <article class="panel quick-actions-panel">
            <div class="panel-heading"><div><span class="eyebrow">QUICK ACCESS</span><h2>Keep things moving</h2></div></div>
            <a class="action-card" href="{{ route('students.index') }}"><span class="action-icon action-lilac"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span><span><strong>Manage roster</strong><small>Add or update student details</small></span><b>→</b></a>
            <a class="action-card" href="{{ route('attendance.index') }}"><span class="action-icon action-mint"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4.5 4.5L19 7"/></svg></span><span><strong>Record attendance</strong><small>Mark today’s class register</small></span><b>→</b></a>
            <a class="action-card" href="{{ route('assessments.index') }}"><span class="action-icon action-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h8l4 4V20a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20V5a1.5 1.5 0 0 1 1.5-1.5z"/><path d="M14.5 3.8V8H19M8.5 12h7M8.5 16h7"/></svg></span><span><strong>Enter assessment scores</strong><small>Keep progress up to date</small></span><b>→</b></a>
        </article>
    </section>

    <section class="panel roster-panel">
        <div class="panel-heading">
            <div><span class="eyebrow">STUDENT SPOTLIGHT</span><h2>Top of the class</h2><p class="muted">Students ranked by their current computed final grade.</p></div>
            <a class="button button-light" href="{{ route('students.index') }}">See full roster <span>→</span></a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>STUDENT</th><th>STUDENT NO.</th><th>MIDTERM</th><th>FINAL GRADE</th><th>LETTER</th><th>STATUS</th></tr></thead>
                <tbody>
                @forelse ($topStudents as $row)
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($row['student']->first_name, 0, 1).substr($row['student']->last_name, 0, 1)) }}</span><span><strong>{{ $row['student']->first_name }} {{ $row['student']->last_name }}</strong><small>{{ $row['student']->middle_initial }}</small></span></div></td>
                        <td class="mono">{{ $row['student']->student_number }}</td>
                        <td>{{ number_format($row['result']['midterm']['grade'], 1) }}</td>
                        <td><strong>{{ number_format($row['result']['final_grade'], 1) }}</strong></td>
                        <td><span class="grade-pill">{{ $row['result']['letter'] }}</span></td>
                        <td><span class="status-pill {{ $row['result']['remarks'] === 'Passed' ? 'status-success' : 'status-warning' }}">{{ $row['result']['remarks'] }}</span></td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="6">No students in the roster yet. Add a student to get started.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
