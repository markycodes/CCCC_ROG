@extends('layouts.app')

@section('title', 'Attendance')
@section('eyebrow', 'Attendance')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">CLASS REGISTER</span><h1>Attendance</h1><p class="muted">Choose Present, Absent, Excused, or Late for each student.</p></div>
        <div class="attendance-date-wrap">
            <form method="GET" action="{{ route('attendance.index') }}" class="date-select-form">
                <label for="attendance-date">CLASS DATE</label>
                <input class="text-input date-input" type="date" name="date" id="attendance-date" value="{{ $date }}">
                <label for="attendance-term">TERM</label>
                <select class="text-input date-input" name="term" id="attendance-term">
                    <option value="midterm" @selected($term === 'midterm')>Midterm</option>
                    <option value="final" @selected($term === 'final')>Final</option>
                </select>
                <button class="button button-light" type="submit">View</button>
            </form>
        </div>
    </section>
    <form method="POST" action="{{ route('attendance.store') }}" class="panel attendance-panel">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">
        <input type="hidden" name="term" value="{{ $term }}">
        <div class="panel-toolbar">
            <div class="attendance-title-wrap"><div class="calendar-date-icon"><strong>{{ \Carbon\Carbon::parse($date)->format('d') }}</strong><small>{{ \Carbon\Carbon::parse($date)->format('M') }}</small></div><div><strong class="panel-title">{{ \Carbon\Carbon::parse($date)->format('l, F j, Y') }}</strong><span class="record-count">{{ $students->count() }} students · {{ $session ? 'Saved register' : 'New register' }}</span></div></div>
            <div class="attendance-summary"><span class="present-count"><strong data-status-count="present">{{ $attendanceCounts->get('present', 0) }}</strong> present</span><span class="summary-divider"></span><span class="absent-count"><strong data-status-count="absent">{{ $attendanceCounts->get('absent', 0) }}</strong> absent</span><span class="summary-divider"></span><span><strong data-status-count="excused">{{ $attendanceCounts->get('excused', 0) }}</strong> excused</span><span class="summary-divider"></span><span><strong data-status-count="late">{{ $attendanceCounts->get('late', 0) }}</strong> late</span></div>
        </div>
        <div class="attendance-table-wrap">
            <table class="data-table attendance-table">
                <thead><tr><th>STUDENT</th><th>STUDENT NO.</th><th class="attendance-action-heading">MARK ABSENT</th></tr></thead>
                <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}</span><span><strong>{{ $student->last_name }}, {{ $student->first_name }}</strong><small>{{ $student->middle_initial ?: 'Student' }}</small></span></div></td>
                        <td class="mono">{{ $student->student_number }}</td>
                        <td class="attendance-action">
                            <select class="text-input" name="statuses[{{ $student->id }}]" data-attendance-status aria-label="Attendance status for {{ $student->first_name }} {{ $student->last_name }}">
                                @foreach ($attendanceStatusOptions as $statusValue => $statusLabel)
                                    <option value="{{ $statusValue }}" @selected(old('statuses.'.$student->id, $attendanceStatuses[$student->id] ?? 'present') === $statusValue)>{{ $statusLabel }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-state">Add students to your roster before taking attendance.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="attendance-footer"><span><span class="info-mark">i</span> Use Excused or Late to keep those records distinct from absences.</span><button class="button button-primary" type="submit">Save attendance <span>→</span></button></div>
    </form>
    <section class="panel recent-attendance-panel">
        <div class="panel-heading"><div><span class="eyebrow">RECENT REGISTERS</span><h2>Attendance history</h2></div><span class="record-count">{{ $recentSessions->count() }} recent sessions</span></div>
        @if ($recentSessions->isEmpty())
            <div class="empty-inline"><span class="empty-icon">◷</span><span><strong>No attendance recorded yet</strong><small>Saved class registers will appear here.</small></span></div>
        @else
            <div class="recent-session-list">
                @foreach ($recentSessions as $recent)
                    <a class="recent-session-item" href="{{ route('attendance.index', ['date' => $recent->date->toDateString(), 'term' => $recent->term]) }}"><span class="history-calendar"><strong>{{ $recent->date->format('d') }}</strong><small>{{ $recent->date->format('M') }}</small></span><span class="history-session-copy"><strong>{{ $recent->date->format('l, F j') }}</strong><small>{{ ucfirst($recent->term) }} · {{ $course->schedule }}</small></span><span class="history-count">{{ $recent->absent_count }} absent</span><span class="history-arrow">→</span></a>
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
