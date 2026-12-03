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
            <div class="stat-top"><span class="stat-icon icon-lilac"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3.5 20v-1.6a5.5 5.5 0 0 1 11 0V20zM16 5.2a3.5 3.5 0 0 1 0 6.7M17.5 14.2a5.5 5.5 0 0 1 3 4.9V20h-3"/></svg></span><span class="stat-trend">ROSTER</span></div>
            <strong class="stat-value">{{ $activeCount }}<small> / 50</small></strong><span class="stat-label">Active students</span>
            <div class="stat-progress"><span style="width: {{ min(100, ($activeCount / 50) * 100) }}%"></span></div>
            <span class="stat-note">of course capacity</span>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-icon icon-mint"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4.5 4.5L19 7"/></svg></span><span class="stat-trend">MIDTERM</span></div>
            <strong class="stat-value">{{ number_format($averageMidterm, 1) }}<small>%</small></strong><span class="stat-label">Class average</span>
            <div class="stat-progress mint-progress"><span style="width: {{ min(100, $averageMidterm) }}%"></span></div>
            <span class="stat-note">weighted assessment score</span>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-icon icon-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h3M8 16.5h3"/></svg></span><span class="stat-trend">ATTENDANCE</span></div>
            <strong class="stat-value">{{ $attendanceRate === null ? '—' : number_format($attendanceRate, 0) }}<small>{{ $attendanceRate === null ? '' : '%' }}</small></strong><span class="stat-label">Attendance rate</span>
            <div class="stat-progress blue-progress"><span style="width: {{ $attendanceRate === null ? 0 : min(100, $attendanceRate) }}%"></span></div>
            <span class="stat-note">{{ $sessionCount }} {{ \Illuminate\Support\Str::plural('session', $sessionCount) }} recorded</span>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-icon icon-amber"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4.5h12A1.5 1.5 0 0 1 19.5 6v14L12 16l-7.5 4V6A1.5 1.5 0 0 1 6 4.5z"/><path d="M9 8h6M9 11.5h6"/></svg></span><span class="stat-trend">GRADEBOOK</span></div>
            <strong class="stat-value">{{ $enteredScores }}<small> / {{ $scoreCapacity }}</small></strong><span class="stat-label">Scores entered</span>
            <div class="stat-progress amber-progress"><span style="width: {{ $scoreCapacity > 0 ? min(100, ($enteredScores / $scoreCapacity) * 100) : 0 }}%"></span></div>
            <span class="stat-note">{{ $assessmentsCount }} assessments · {{ $atRiskCount }} below passing</span>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel performance-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">GRADE SNAPSHOT</span><h2>Class performance</h2><p class="muted">Final-grade distribution across {{ $activeCount }} active students.</p></div>
                <a class="subtle-link" href="{{ route('grades.index') }}">View grade report <span>→</span></a>
            </div>
            <div class="chart-summary"><strong>{{ number_format($averageFinal, 1) }}<small>%</small></strong><span>Average final grade</span><span class="chart-legend"><i></i> Student share</span></div>
            <div class="distribution-chart">
                @foreach ($distribution as $band)
                    <div class="distribution-row">
                        <span class="distribution-label">{{ $band['label'] }}</span>
                        <div class="distribution-track"><span class="bar-{{ $band['color'] }}" style="width: {{ $band['percent'] }}%"></span></div>
                        <strong>{{ $band['count'] }}</strong>
                    </div>
                @endforeach
            </div>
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
