@extends('layouts.app')

@section('title', 'Attendance')
@section('eyebrow', 'Attendance')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">CLASS REGISTER</span><h1>Attendance</h1><p class="muted">Turn on the switch to mark a student absent. Off means present.</p></div>
        <div class="attendance-date-wrap">
            <form method="GET" action="{{ route('attendance.index') }}" class="date-select-form">
                <label for="attendance-date">CLASS DATE</label>
                <input class="text-input date-input" type="date" name="date" id="attendance-date" value="{{ $date }}">
                <span class="active-period-caption"><span>ACTIVE PERIOD</span><strong>{{ $activePeriodLabel }}</strong></span>
                <button class="button button-light" type="submit">View</button>
            </form>
        </div>
    </section>
    @if ($sessionPeriodMismatch)
        <div class="assessment-info-strip" role="status">
            <span class="assessment-info-icon">i</span>
            <span>This register is saved under {{ \App\Models\User::GRADING_PERIODS[$term] }}. Switch the active grading period to edit it; saved attendance will not be moved between periods.</span>
        </div>
    @endif
    <form method="POST" action="{{ route('attendance.store') }}" class="panel attendance-panel">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">
        <div class="panel-toolbar">
            <div class="attendance-title-wrap"><div class="calendar-date-icon"><strong>{{ \Carbon\Carbon::parse($date)->format('d') }}</strong><small>{{ \Carbon\Carbon::parse($date)->format('M') }}</small></div><div><strong class="panel-title">{{ \Carbon\Carbon::parse($date)->format('l, F j, Y') }}</strong><span class="record-count">{{ $students->count() }} students · {{ $session ? 'Saved register' : 'New register' }}</span></div></div>
            <div class="attendance-summary"><span class="present-count"><strong data-status-count="present">{{ $students->count() - $attendanceCounts->get('absent', 0) }}</strong> present</span><span class="summary-divider"></span><span class="absent-count"><strong data-status-count="absent">{{ $attendanceCounts->get('absent', 0) }}</strong> absent</span></div>
        </div>
        @php
            $oldAbsentStudentIds = old('absent');
            $oldAbsentStudentIds = is_array($oldAbsentStudentIds)
                ? array_map('intval', $oldAbsentStudentIds)
                : null;
        @endphp
        <div class="attendance-table-wrap">
            <table class="data-table attendance-table">
                <thead><tr><th>STUDENT</th><th>STUDENT NO.</th><th class="attendance-action-heading">PRESENT / ABSENT</th></tr></thead>
                <tbody>
                @forelse ($students as $student)
                    @php
                        $isAbsent = is_array($oldAbsentStudentIds)
                            ? in_array((int) $student->id, $oldAbsentStudentIds, true)
                            : ($attendanceStatuses[$student->id] ?? 'present') === 'absent';
                    @endphp
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}</span><span><strong>{{ $student->last_name }}, {{ $student->first_name }}</strong><small>{{ $student->middle_initial ?: 'Student' }}</small></span></div></td>
                        <td class="mono">{{ $student->student_number }}</td>
                        <td class="attendance-action">
                            <label class="attendance-toggle">
                                <input type="checkbox" name="absent[]" value="{{ $student->id }}" data-attendance-status role="switch" aria-label="Mark absent for {{ $student->first_name }} {{ $student->last_name }}" @checked($isAbsent) @disabled($sessionPeriodMismatch)>
                                <span class="toggle-track" aria-hidden="true"></span>
                                <span class="toggle-copy" data-attendance-label>{{ $isAbsent ? 'Absent' : 'Present' }}</span>
                            </label>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-state">Add students to your roster before taking attendance.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="attendance-footer"><span><span class="info-mark">i</span> On marks absent; off marks present.</span><button class="button button-primary" type="submit" @disabled($sessionPeriodMismatch)>Save attendance <span>→</span></button></div>
    </form>
    <section class="panel recent-attendance-panel">
        <div class="panel-heading"><div><span class="eyebrow">RECENT REGISTERS</span><h2>Attendance history</h2></div><span class="record-count">{{ $recentSessions->count() }} recent sessions</span></div>
        @if ($recentSessions->isEmpty())
            <div class="empty-inline"><span class="empty-icon">◷</span><span><strong>No attendance recorded yet</strong><small>Saved class registers will appear here.</small></span></div>
        @else
            <div class="recent-session-list">
                @foreach ($recentSessions as $recent)
                    <a class="recent-session-item" href="{{ route('attendance.index', ['date' => $recent->date->toDateString()]) }}"><span class="history-calendar"><strong>{{ $recent->date->format('d') }}</strong><small>{{ $recent->date->format('M') }}</small></span><span class="history-session-copy"><strong>{{ $recent->date->format('l, F j') }}</strong><small>{{ \App\Models\User::GRADING_PERIODS[$recent->term] }} · {{ $course->schedule }}</small></span><span class="history-count">{{ $recent->absent_count }} absent</span><span class="history-arrow">→</span></a>
                @endforeach
            </div>
        @endif
    </section>
    <section class="panel attendance-formula-panel">
        <div class="panel-heading"><div><span class="eyebrow">WORKBOOK FORMULA</span><h2>Attendance scores by term</h2></div><span class="record-count">Auto-calculated</span></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>STUDENT</th><th>MIDTERM ABSENCES</th><th>MIDTERM ATTENDANCE</th><th>FINAL ABSENCES</th><th>FINALS ATTENDANCE</th></tr></thead>
                <tbody>
                @forelse ($students as $student)
                    @php($attendanceResult = $attendanceResults[$student->id])
                    <tr>
                        <td>{{ $student->last_name }}, {{ $student->first_name }}</td>
                        <td>{{ $attendanceResult['midterm_absences'] }}</td>
                        <td>{{ number_format($attendanceResult['midterm_percentage'], 2) }}%</td>
                        <td>{{ $attendanceResult['final_absences'] }}</td>
                        <td>{{ number_format($attendanceResult['final_percentage'], 2) }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Add students to your roster to see workbook attendance calculations.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="grade-report-note"><span class="info-mark">i</span> Midterm = 100 - absences / 0.18. Finals = 100 - absences / 0.36.</div>
    </section>
@endsection
