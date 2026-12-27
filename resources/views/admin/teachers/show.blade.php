@extends('layouts.app')

@section('title', $teacher->name)
@section('eyebrow', 'Teacher records')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">TEACHER RECORDS</span><h1>{{ $teacher->name }}</h1><p class="muted">{{ $teacher->email }} · Program head: {{ $teacher->programHead?->name ?? 'Not assigned' }} · Read-only class overview</p></div>
        <div class="table-actions">
            @if ($isAdmin)
                <button type="button" class="button button-light" data-open-modal="assign-program-head" aria-controls="assign-program-head" aria-haspopup="dialog">Assign program head</button>
                <button type="button" class="button button-dark" data-open-modal="add-teacher-course" aria-controls="add-teacher-course" aria-haspopup="dialog"><span class="button-plus">＋</span> Add class/course</button>
            @endif
            @if ($isRegistrar)
                <button type="button" class="button button-dark" data-open-modal="create-teacher-section" aria-controls="create-teacher-section" aria-haspopup="dialog"><span class="button-plus">＋</span> Create course section</button>
            @endif
            <a class="button button-light" href="{{ route($directoryRoute) }}">← Teacher directory</a>
        </div>
    </section>
    @if ($isAdmin)
        <dialog class="app-modal" id="assign-program-head" aria-labelledby="program-head-modal-title" @if (request()->query('modal') === 'program-head') data-auto-open @endif>
            <div class="modal-header">
                <div><span class="eyebrow">TEACHER ACCOUNT</span><h2 id="program-head-modal-title">Assign a program head</h2><p class="muted">Choose who can monitor this teacher’s records.</p></div>
                <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
            </div>
            <form method="POST" action="{{ route('admin.teachers.program-head.update', ['teacher' => $teacher, 'course' => $course?->id]) }}" class="modal-content">
                @csrf
                @method('PATCH')
                @include('partials.modal-errors', ['errorBag' => 'programHead'])
                <label><span>Program head</span>
                    <select class="select-input" name="program_head_id">
                        <option value="" @selected((string) old('program_head_id', $teacher->program_head_id) === '')>Not assigned</option>
                        @foreach ($programHeads as $programHead)
                            <option value="{{ $programHead->id }}" @selected((string) old('program_head_id', $teacher->program_head_id) === (string) $programHead->id)>{{ $programHead->name }} · {{ $programHead->email }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="modal-actions"><button class="button button-light" type="button" data-close-modal>Cancel</button><button class="button button-primary" type="submit">Save assignment</button></div>
            </form>
        </dialog>
        <dialog class="app-modal modal-wide" id="add-teacher-course" aria-labelledby="teacher-course-modal-title" @if (request()->query('modal') === 'course') data-auto-open @endif>
            <div class="modal-header">
                <div><span class="eyebrow">TEACHER ACCOUNT</span><h2 id="teacher-course-modal-title">Add a class or course</h2><p class="muted">Create a new class workspace for {{ $teacher->name }}.</p></div>
                <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
            </div>
            <div class="modal-content">
                @include('partials.modal-errors', ['errorBag' => 'course'])
                @include('courses._form', [
                    'action' => route('admin.teachers.courses.store', ['teacher' => $teacher, 'course' => $course?->id]),
                    'course' => null,
                    'editing' => false,
                ])
            </div>
        </dialog>
    @endif
    @if ($isRegistrar)
        <dialog class="app-modal modal-wide bottom-sheet" id="create-teacher-section" aria-labelledby="teacher-section-modal-title" @if (request()->query('modal') === 'course') data-auto-open @endif>
            <div class="modal-header">
                <div><span class="eyebrow">COURSE SECTION</span><h2 id="teacher-section-modal-title">Create a course section</h2><p class="muted">Add a separate section for {{ $teacher->name }}. The section will be available when assigning students.</p></div>
                <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
            </div>
            <div class="modal-content">
                @include('partials.modal-errors', ['errorBag' => 'course'])
                @include('courses._form', [
                    'action' => route('oversight.teachers.sections.store', ['teacher' => $teacher, 'course' => $course?->id]),
                    'course' => null,
                    'editing' => false,
                    'showProgramHeads' => true,
                    'programHeads' => $programHeads,
                    'teacher' => $teacher,
                    'showAvailableCourses' => true,
                    'availableCourses' => $availableCourses,
                ])
            </div>
        </dialog>
    @endif
    @if ($courses->isNotEmpty())
        <div class="term-switcher course-tabs" aria-label="Teacher courses">
            @foreach ($courses as $teacherCourse)
                <a class="{{ $course?->id === $teacherCourse->id ? 'selected' : '' }}" href="{{ route($showRoute, ['teacher' => $teacher, 'course' => $teacherCourse->id]) }}">{{ $teacherCourse->course_code }} <span>{{ $teacherCourse->section }}</span></a>
            @endforeach
        </div>
    @endif
    @if (!$course)
        <section class="panel unassigned-detail">
            <span class="admin-stat-mark icon-amber">!</span>
            <div><strong>No class is assigned yet</strong><p class="muted">This teacher account has no course or student records.</p></div>
        </section>
    @else
        <section class="admin-course-banner">
            <div><span class="course-code">{{ $course->course_code }}</span><span class="admin-active-tag"><i></i>{{ $course->semester }} · {{ $course->academic_year }}</span><h2>{{ $course->course_title }}</h2><p>{{ $course->section }} <span>·</span> {{ $course->schedule }} <span>·</span> Room {{ $course->room }} <span>·</span> {{ $course->credits }} credits</p></div>
            <span class="read-only-badge"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg> Read only</span>
        </section>
        <section class="admin-stat-grid teacher-record-stats">
            <article class="admin-stat-card"><div><small>STUDENTS</small><strong>{{ $students->count() }}</strong><span>{{ $students->where('status', 'active')->count() }} active</span></div></article>
            <article class="admin-stat-card"><div><small>CLASS FINAL AVERAGE</small><strong>{{ number_format($averageFinal, 1) }}%</strong><span>Based on current saved scores</span></div></article>
            <article class="admin-stat-card"><div><small>ATTENDANCE RATE</small><strong>{{ $attendanceRate === null ? '—' : number_format($attendanceRate, 1).'%' }}</strong><span>{{ $attendanceSessions->count() }} recent sessions</span></div></article>
            <article class="admin-stat-card"><div><small>GRADEBOOK</small><strong>{{ $enteredScores }} / {{ $students->count() * $assessmentsCount }}</strong><span>{{ $assessmentsCount }} assessments</span></div></article>
        </section>
        <section class="panel admin-record-panel">
            <div class="panel-heading"><div><span class="eyebrow">ENROLLED LEARNERS</span><h2>Student roster</h2><p class="muted">Attendance totals and computed final grades.</p></div></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>STUDENT</th><th>STUDENT NO.</th><th>STATUS</th><th>ABSENCES</th><th>MIDTERM</th><th>FINAL GRADE</th><th>LETTER</th></tr></thead>
                    <tbody>
                    @forelse ($students as $student)
                        @php($gradeRow = $gradeRows->firstWhere('student.id', $student->id))
                        <tr>
                            <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}</span><span><strong>{{ $student->last_name }}, {{ $student->first_name }}</strong><small>{{ $student->middle_initial ?: 'Student' }}</small></span></div></td>
                            <td class="mono">{{ $student->student_number }}</td>
                            <td><span class="status-pill {{ $student->status === 'active' ? 'status-success' : 'status-muted' }}">{{ strtoupper($student->status) }}</span></td>
                            <td>{{ $student->absences_count }}</td>
                            <td>{{ number_format($gradeRow['result']['midterm']['grade'], 1) }}</td>
                            <td><strong>{{ number_format($gradeRow['result']['final_grade'], 1) }}</strong></td>
                            <td><span class="grade-pill">{{ $gradeRow['result']['letter'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">This course has no students yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel admin-record-panel">
            <div class="panel-heading"><div><span class="eyebrow">CLASS REGISTERS</span><h2>Attendance history</h2><p class="muted">Recent saved registers for this teacher’s class.</p></div></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>CLASS DATE</th><th>STUDENTS RECORDED</th><th>ABSENT</th><th>PRESENT</th></tr></thead>
                    <tbody>
                    @forelse ($attendanceSessions as $session)
                        <tr><td><strong>{{ $session->date->format('F j, Y') }}</strong></td><td>{{ $session->entries_count }}</td><td><span class="history-count">{{ $session->absent_count }} absent</span></td><td>{{ max(0, $session->entries_count - $session->absent_count) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">No attendance sessions have been recorded for this class.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel admin-record-panel">
            <div class="panel-heading"><div><span class="eyebrow">ASSESSMENT PROGRESS</span><h2>Class assessments</h2><p class="muted">Assessment structure and maximum points. Score edits remain with the teacher.</p></div></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>ASSESSMENT</th><th>TERM</th><th>CATEGORY</th><th>MAX SCORE</th><th>WEIGHT</th><th>SCORES ENTERED</th></tr></thead>
                    <tbody>
                    @forelse ($assessments as $assessment)
                        <tr><td><strong>{{ $assessment->title }}</strong></td><td>{{ ucfirst($assessment->term) }}</td><td>{{ ucfirst(str_replace('_', ' ', $assessment->category)) }}</td><td>{{ number_format($assessment->max_score, 2) }}</td><td>{{ number_format((App\Services\GradeCalculator::weightsFor($assessment->term)[$assessment->category] ?? 0) * 100) }}%</td><td>{{ $assessment->scores_count }} / {{ $students->count() }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No assessments have been set up for this course.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
