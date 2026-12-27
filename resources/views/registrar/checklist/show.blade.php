@extends('layouts.registrar-checklist')

@section('title', $student->fullName().' · Student checklist')
@section('body-attributes')
    data-student-id="{{ $student->id }}"
@endsection

@section('content')
    <script>
        window.studentCurriculum = @js($curriculum);
        window.completedCourseGrades = @js($completedCourseGrades);
        window.studentTotalUnits = {{ $totalUnits }};
    </script>
    <main id="home" class="page-shell student-detail-page">
        <div class="student-detail-layout">
            <aside class="year-rail student-year-rail" aria-label="Choose an academic year">
                <span class="rail-label">YOUR YEARS</span>
                <div id="year-tabs" class="year-tabs" role="tablist" aria-label="Academic year"></div>
                <div class="rail-note">
                    <span class="rail-note-icon" aria-hidden="true">i</span>
                    <p>Grades appear here only after the teacher submits the course results. The Registrar view is read-only.</p>
                </div>
            </aside>

            <div class="student-detail-main">
                <section class="student-record-bar">
                    <div class="student-record-summary">
                        <span class="student-record-label">STUDENT RECORD</span>
                        <strong>{{ $student->student_number }}</strong>
                        <span class="student-program-badge">Enrolled program: {{ $programCode }}</span>
                        <span class="student-program-badge">Enrollment status: {{ $enrollmentStatus === 'for_enrollment' ? 'For Enrollment' : ($enrollmentStatus === 'enrolled' ? 'Enrolled' : 'Not Enrolled') }}</span>
                        <span>Course record: {{ $student->course?->course_code ?? '—' }} · {{ $student->course?->section ?? '—' }} · {{ $student->course?->academic_year ?? '—' }}</span>
                    </div>
                    <div class="student-record-actions">
                        <button
                            class="student-record-action"
                            type="button"
                            data-open-modal="assign-current-student"
                            aria-haspopup="dialog"
                            aria-controls="assign-current-student"
                        >Assign to teacher</button>
                        <button
                            class="student-record-action"
                            type="button"
                            data-prospectus-preview
                            data-prospectus-url="{{ route('registrar.prospectus.preview', $student) }}"
                            data-student-name="{{ $student->fullName() }}"
                            aria-haspopup="dialog"
                            aria-controls="prospectus-preview-dialog"
                            aria-label="Preview prospectus for {{ $student->fullName() }}"
                        >Preview prospectus <span aria-hidden="true">↗</span></button>
                    </div>
                </section>

                <section class="welcome-row" aria-labelledby="welcome-title">
                    <div class="welcome-copy">
                        <div class="eyebrow"><span class="eyebrow-line"></span> STUDENT COURSE CHECKLIST <span class="eyebrow-year">CURRICULUM</span></div>
                        <h1 id="welcome-title">Course checklist<br><span>{{ $student->fullName() }}.</span></h1>
                        <p class="welcome-intro">Review the official {{ $programCode }} curriculum. A course grade is displayed only after the teacher submits that course’s grades.</p>
                        <a class="primary-link" href="#curriculum">Review courses <span aria-hidden="true">↓</span></a>
                    </div>
                    <aside class="student-curriculum-summary">
                        <span>ACADEMIC PROGRAM</span>
                        <strong>{{ $programName }}</strong>
                        <span>{{ $programCode }} · assigned prospectus</span>
                        <div><span>Courses</span><strong>{{ $totalCourses }}</strong></div>
                        <div><span>Semesters</span><strong>{{ count($curriculum) * 2 }}</strong></div>
                        <div><span>Total units</span><strong>{{ $totalUnits }}</strong></div>
                    </aside>
                </section>

                <section class="dashboard" aria-label="Degree progress">
                    <div class="dashboard-heading">
                        <div>
                            <div class="eyebrow"><span class="eyebrow-line"></span> COURSE RECORD</div>
                            <h2>Progress for {{ $student->student_number }}.</h2>
                        </div>
                        <span class="save-note" aria-live="polite"><span id="save-icon" class="save-check" aria-hidden="true">✓</span> <span id="save-label">Read-only Registrar view</span></span>
                    </div>
                    <div class="stats-grid">
                        <article class="stat-card stat-progress">
                            <div class="stat-copy">
                                <span class="stat-label">OVERALL PROGRESS</span>
                                <strong id="overall-percent" class="stat-value"><span id="overall-number">0</span><span class="stat-percent-suffix">%</span></strong>
                                <span id="overall-detail" class="stat-detail">0 of {{ $totalCourses }} courses complete</span>
                            </div>
                            <div id="progress-ring" class="progress-ring" role="img" aria-label="0 percent of courses completed">
                                <div class="ring-inner"><span id="ring-percent">0%</span><small>COMPLETE</small></div>
                            </div>
                        </article>
                        <article class="stat-card">
                            <span class="stat-indicator" aria-hidden="true">✓</span>
                            <span class="stat-label">COURSES COMPLETED</span>
                            <strong id="completed-count" class="stat-value">0</strong>
                            <span id="course-count-detail" class="stat-detail">across {{ count($curriculum) * 2 }} semesters</span>
                        </article>
                        <article class="stat-card">
                            <span class="stat-indicator" aria-hidden="true">U</span>
                            <span class="stat-label">UNITS EARNED</span>
                            <strong id="earned-units" class="stat-value">0<span class="unit-suffix"> / {{ $totalUnits }}</span></strong>
                            <span class="stat-detail">Curriculum total: {{ $totalUnits }} units.</span>
                        </article>
                        <article class="stat-card stat-next">
                            <span class="stat-label">UP NEXT</span>
                            <strong id="next-course-title" class="next-course">Course grades pending</strong>
                            <span id="next-course-detail" class="stat-detail">Submitted grades will appear here.</span>
                            <a href="#curriculum" class="text-link">View checklist <span aria-hidden="true">→</span></a>
                        </article>
                    </div>
                </section>

                <section id="curriculum" class="curriculum-section" aria-labelledby="curriculum-title">
                    <div class="curriculum-heading">
                        <div>
                            <div class="eyebrow"><span class="eyebrow-line"></span> OFFICIAL CURRICULUM</div>
                            <h2 id="curriculum-title">Course checklist</h2>
                            <p class="section-subtitle">Read-only view. Unsubmitted course grades are not shown.</p>
                        </div>
                        <div class="curriculum-actions">
                            <label class="search-box">
                                <span class="search-icon" aria-hidden="true">
                                    <svg viewBox="0 0 20 20" fill="none"><circle cx="8.8" cy="8.8" r="5.6" stroke="currentColor" stroke-width="1.6"/><path d="m13 13 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                </span>
                                <input id="course-search" type="search" placeholder="Find a course..." autocomplete="off" aria-label="Find a course">
                            </label>
                        </div>
                    </div>

                    <div class="curriculum-layout">
                        <div class="semester-panel">
                            <div class="semester-header">
                                <div class="semester-heading">
                                    <span id="semester-kicker" class="semester-kicker">YEAR ONE</span>
                                    <h3 id="semester-title">First semester</h3>
                                    <span id="semester-subtitle" class="semester-subtitle">Course records</span>
                                </div>
                                <div class="semester-controls">
                                    <div id="semester-tabs" class="semester-tabs" role="tablist" aria-label="Choose a semester">
                                        <button class="semester-tab is-active" type="button" role="tab" aria-selected="true" data-semester="0">First semester</button>
                                        <button class="semester-tab" type="button" role="tab" aria-selected="false" data-semester="1">Second semester</button>
                                    </div>
                                    <div class="term-progress" aria-live="polite">
                                        <div class="term-progress-copy"><span>SUBMITTED GRADES</span><strong id="semester-progress-text">0 / 0</strong></div>
                                        <div class="term-progress-track"><span id="semester-progress-bar"></span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="course-list-head" aria-hidden="true"><span>COURSE / SUBMITTED GRADE</span><span>UNITS</span><span>STATUS</span></div>
                            <div id="course-list" class="course-list"></div>
                            <div id="empty-state" class="empty-state" role="status" hidden>
                                <span aria-hidden="true">⌕</span>
                                <strong>No courses found</strong>
                                <p>Try a different course title or code.</p>
                            </div>
                            <div class="semester-footer">
                                <span>Only final grades from submitted course rosters are included.</span>
                            </div>
                        </div>
                    </div>
                </section>

                <footer class="page-footer">
                    <a class="footer-brand" href="{{ route('registrar.checklist.index') }}"><span class="footer-mark" aria-hidden="true">CCCC</span> Student records</a>
                    <span>{{ $totalUnits }} total curriculum units</span>
                    <a href="#home" class="back-to-top">Back to top ↑</a>
                </footer>
            </div>

            <aside class="student-switcher" aria-label="Student records">
                <div class="student-switcher-heading">
                    <span>STUDENT RECORDS</span>
                    <strong>{{ $studentRecordsCount }}</strong>
                </div>
                <form method="GET" action="{{ route('registrar.checklist.index') }}" class="student-switcher-search">
                    <input id="student-switcher-search" type="search" name="q" placeholder="Find student..." autocomplete="off" aria-label="Search all student records">
                </form>
                <nav class="student-switcher-list" aria-label="Students">
                    @foreach ($studentRecords as $studentRecord)
                        @php
                            $studentProgramName = $programOptions[$studentRecord->program] ?? null;
                            $progress = $studentProgress[$studentRecord->id] ?? ['completed' => 0, 'total' => 0, 'percent' => 0];
                            $isCurrentStudent = $studentRecord->id === $student->id;
                        @endphp
                        <article
                            class="student-switcher-item{{ $isCurrentStudent ? ' is-active' : '' }}"
                            data-student-name="{{ $studentRecord->fullName() }}"
                            data-student-id="{{ $studentRecord->student_number }}"
                        >
                            <span class="student-switcher-avatar" aria-hidden="true">{{ strtoupper(substr($studentRecord->first_name, 0, 1)) }}</span>
                            <span class="student-switcher-copy">
                                <strong>{{ $studentRecord->fullName() }}</strong>
                                <span>{{ $studentRecord->student_number }}</span>
                                <span class="student-switcher-progress" role="img" aria-label="{{ $progress['completed'] }} of {{ $progress['total'] }} courses passed">
                                    <i style="width: {{ $progress['percent'] }}%"></i>
                                </span>
                            </span>
                            @if ($isCurrentStudent)
                                <span class="student-switcher-current" aria-label="Current student">•</span>
                            @elseif ($studentProgramName)
                                <a class="student-switcher-arrow" href="{{ route('registrar.checklist.show', $studentRecord) }}" aria-label="Open checklist for {{ $studentRecord->fullName() }}">→</a>
                            @else
                                <span class="student-switcher-arrow" aria-label="Program must be assigned by a teacher">·</span>
                            @endif
                        </article>
                    @endforeach
                    <p id="student-switcher-empty" class="student-switcher-empty" role="status" hidden>No student records match your search.</p>
                </nav>
                <a class="student-switcher-all" href="{{ route('registrar.checklist.index') }}">View all student records <span aria-hidden="true">→</span></a>
            </aside>
        </div>
        <p id="announcement" class="visually-hidden" aria-live="polite"></p>
    </main>
    <dialog class="app-modal bottom-sheet" id="assign-current-student" aria-labelledby="assign-current-student-title">
        <div class="modal-header">
            <div>
                <span class="eyebrow">STUDENT ASSIGNMENT</span>
                <h2 id="assign-current-student-title">Assign {{ $student->fullName() }}</h2>
                <p class="muted">The student will appear in the selected teacher's account.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
        </div>
        <form method="POST" action="{{ route('registrar.checklist.assign') }}" class="modal-content">
            @csrf
            <input type="hidden" name="student_id" value="{{ $student->id }}">
            <label>
                <span>Teacher course section</span>
                <select class="select-input" name="course_id" data-assignment-course-select required>
                    <option value="">Select a course section</option>
                    @foreach ($teacherCourses as $teacherCourse)
                        @php($courseCodeKey = \Illuminate\Support\Str::upper((string) preg_replace('/\s+/', '', trim($teacherCourse->course_code))))
                        @php($isAlreadyAssigned = in_array($courseCodeKey, $assignedCourseCodes, true))
                        <option
                            value="{{ $teacherCourse->id }}"
                            data-course-code="{{ $teacherCourse->course_code }}"
                            @disabled($isAlreadyAssigned)
                            @selected((string) old('course_id') === (string) $teacherCourse->id && ! $isAlreadyAssigned)
                        >
                            {{ $teacherCourse->course_code }} - {{ $teacherCourse->course_title }} · {{ $teacherCourse->section }} · {{ $teacherCourse->teacher?->name }}{{ $isAlreadyAssigned ? ' · Already assigned' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <p class="muted" data-assignment-hint role="status">
                @if ($assignedCourses->isEmpty())
                    No subjects are assigned to this student yet.
                @else
                    Already assigned:
                    @foreach ($assignedCourses as $assignedCourse)
                        {{ $assignedCourse->course_code }} · {{ $assignedCourse->section }} ({{ $assignedCourse->teacher?->name ?? 'No teacher' }}){{ $loop->last ? '.' : ';' }}
                    @endforeach
                    These subjects are disabled.
                @endif
            </p>
            @error('course_id')
                <p class="muted" role="alert">{{ $message }}</p>
            @enderror
            @if ($teacherCourses->isEmpty())
                <p class="muted">No course sections are available. Create a section from the Teacher records page first.</p>
            @endif
            <div class="modal-actions">
                <button class="button button-light" type="button" data-close-modal>Cancel</button>
                <button class="button button-primary" type="submit" @disabled($teacherCourses->isEmpty())>Assign student</button>
            </div>
        </form>
    </dialog>
    <dialog id="prospectus-preview-dialog" class="student-prospectus-dialog" aria-labelledby="prospectus-preview-title">
        <div class="student-prospectus-modal">
            <header class="student-prospectus-modal-header">
                <div>
                    <span class="students-eyebrow">STUDENT RECORD</span>
                    <h2 id="prospectus-preview-title">Prospectus preview</h2>
                </div>
                <button class="student-prospectus-close" type="button" data-close-prospectus aria-label="Close prospectus preview">×</button>
            </header>
            <div class="student-prospectus-viewer">
                <p class="student-prospectus-loading" data-prospectus-loading role="status">Preparing the prospectus PDF…</p>
                <div class="student-prospectus-error" data-prospectus-error role="alert" hidden>
                    <strong>Could not load the prospectus.</strong>
                    <p>Please try again. If the problem continues, contact your administrator.</p>
                    <button class="button button-light" type="button" data-prospectus-retry>Try again</button>
                </div>
                <iframe id="prospectus-preview-frame" data-prospectus-frame title="Student prospectus PDF" hidden></iframe>
            </div>
        </div>
    </dialog>
    <script src="{{ asset('js/student-checklist.js') }}?v={{ md5_file(public_path('js/student-checklist.js')) }}" defer></script>
@endsection
