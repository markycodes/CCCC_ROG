@extends('layouts.registrar-checklist')

@section('title', 'Student records')
@section('body-classes', 'internal-portal registrar-portal')

@section('content')
    <main id="home" class="records-page">
        <section class="records-heading" aria-labelledby="student-records-title">
            <div>
                <p class="portal-kicker"><span></span> REGISTRAR RECORDS</p>
                <h1 id="student-records-title">Student records</h1>
                <p>Review student records, official curricula, and submitted course grades across all programs.</p>
            </div>
            <div class="records-count" aria-live="polite" aria-atomic="true">
                <strong>{{ $students->total() }}</strong>
                <span>{{ $students->total() === 1 ? 'student' : 'students' }} on this list</span>
            </div>
            <img class="records-heading-watermark" src="{{ asset('assets/img/cccc.png') }}" alt="" aria-hidden="true">
        </section>

        <div class="records-layout">
            <section class="records-list" aria-labelledby="student-list-title">
                <div class="records-list-heading">
                    <div>
                        <h2 id="student-list-title">Student directory</h2>
                        <p>Search by name or student number, or filter by school year and program.</p>
                    </div>
                    <div class="student-directory-controls">
                        <button class="student-assignment-button" type="button" data-open-modal="assign-student-section" aria-controls="assign-student-section" aria-haspopup="dialog">
                            Assign student
                        </button>
                        <div class="student-view-toggle" role="group" aria-label="Student directory view">
                            <button class="student-view-button" type="button" data-student-view="card" aria-label="Card view" aria-pressed="true" title="Card view">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>
                            </button>
                            <button class="student-view-button" type="button" data-student-view="list" aria-label="List view" aria-pressed="false" title="List view">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"></path><circle cx="3.5" cy="6" r=".5"></circle><circle cx="3.5" cy="12" r=".5"></circle><circle cx="3.5" cy="18" r=".5"></circle></svg>
                            </button>
                        </div>
                        <form class="student-record-filters" method="GET" action="{{ route('registrar.checklist.index') }}">
                        <label class="student-search">
                            <span>Find a student</span>
                            <input id="student-search" name="q" type="search" value="{{ $search }}" placeholder="Name or student number" autocomplete="off" aria-controls="student-card-list">
                        </label>
                        <label class="school-year-filter">
                            <span>School year</span>
                            <select id="school-year-filter" name="school_year" aria-controls="student-card-list">
                                <option value="">All school years</option>
                                @foreach ($schoolYearOptions as $schoolYear)
                                    <option value="{{ $schoolYear }}" @selected($selectedSchoolYear === $schoolYear)>{{ $schoolYear }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="school-year-filter">
                            <span>Program</span>
                            <select id="program-filter" name="program" aria-controls="student-card-list">
                                <option value="">All programs</option>
                                @foreach ($programOptions as $program => $programName)
                                    <option value="{{ $program }}" @selected($selectedProgram === $program)>{{ $program }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="student-filter-submit" type="submit">Search</button>
                        @if ($search !== '' || $selectedProgram !== '' || $selectedSchoolYear !== '')
                            <a class="student-filter-reset" href="{{ route('registrar.checklist.index') }}">Clear</a>
                        @endif
                        </form>
                    </div>
                </div>

                <div id="student-directory-results" aria-busy="false">
                    @if ($students->isEmpty())
                        <div class="records-empty">
                            @if ($students->total() > 0)
                                <h3>No students match these filters</h3>
                                <p>Try changing your search or clearing the selected filters.</p>
                                <a class="student-filter-reset" href="{{ route('registrar.checklist.index') }}">Clear filters</a>
                            @else
                                <span class="records-empty-mark" aria-hidden="true">+</span>
                                <h3>No student records yet</h3>
                                <p>Student records will appear here when they are added to a course.</p>
                            @endif
                        </div>
                    @else
                        <div id="student-card-list" class="student-card-list">
                            @foreach ($students as $student)
                                @php
                                    $studentName = $student->fullName();
                                    $programName = $programOptions[$student->program] ?? null;
                                    $progress = $studentProgress[$student->id] ?? ['completed' => 0, 'total' => 0, 'percent' => 0];
                                    $enrollmentStatus = $enrollmentStatuses[$student->student_number] ?? 'not_enrolled';
                                @endphp
                                @if ($programName)
                                    <a class="student-card" href="{{ route('registrar.checklist.show', $student) }}">
                                @else
                                    <article class="student-card">
                                @endif
                                    <span class="student-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($studentName, 0, 1)) }}</span>
                                    <span class="student-card-main">
                                        <strong>{{ $studentName }}</strong>
                                        <span>{{ $student->student_number }} <i>·</i> {{ $student->course?->academic_year ?? 'Academic year unavailable' }}</span>
                                        <span>{{ $programName ?? 'Program not assigned' }} <i>·</i> {{ $student->course?->section ?? 'No course record' }}</span>
                                        <span class="status-pill {{ $enrollmentStatus === 'for_enrollment' ? 'status-success' : 'status-muted' }}">
                                            {{ $enrollmentStatus === 'for_enrollment' ? 'For Enrollment' : ($enrollmentStatus === 'enrolled' ? 'Enrolled' : 'Not Enrolled') }}
                                        </span>
                                        @if ($progress['total'] > 0)
                                            <span class="student-card-progress">
                                                <span><i style="width: {{ $progress['percent'] }}%"></i></span>
                                                <small>{{ $progress['completed'] }} / {{ $progress['total'] }} courses passed</small>
                                            </span>
                                        @endif
                                    </span>
                                    @if ($programName)
                                        <span class="student-card-arrow" aria-hidden="true">→</span>
                                    @endif
                                @if ($programName)
                                    </a>
                                @else
                                    </article>
                                @endif
                            @endforeach
                        </div>

                        <nav class="student-pagination" aria-label="Student directory pagination">
                            <p class="student-pagination-summary">
                                Showing <strong>{{ $students->firstItem() }}</strong>–<strong>{{ $students->lastItem() }}</strong>
                                of <strong>{{ $students->total() }}</strong> students
                            </p>
                            <div class="student-pagination-links">
                                @php($paginationPages = $students->getUrlRange(max(1, $students->currentPage() - 2), min($students->lastPage(), $students->currentPage() + 2)))

                                @if ($students->onFirstPage())
                                    <span class="student-pagination-control is-disabled" aria-disabled="true">Previous</span>
                                @else
                                    <a class="student-pagination-control" href="{{ $students->previousPageUrl() }}" rel="prev">Previous</a>
                                @endif

                                @if (array_key_first($paginationPages) > 1)
                                    <a class="student-pagination-page" href="{{ $students->url(1) }}" aria-label="Page 1">1</a>
                                    @if (array_key_first($paginationPages) > 2)
                                        <span class="student-pagination-ellipsis" aria-hidden="true">...</span>
                                    @endif
                                @endif

                                @foreach ($paginationPages as $page => $url)
                                    @if ($page === $students->currentPage())
                                        <span class="student-pagination-page is-current" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a class="student-pagination-page" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                                    @endif
                                @endforeach

                                @if (array_key_last($paginationPages) < $students->lastPage())
                                    @if (array_key_last($paginationPages) < $students->lastPage() - 1)
                                        <span class="student-pagination-ellipsis" aria-hidden="true">...</span>
                                    @endif
                                    <a class="student-pagination-page" href="{{ $students->url($students->lastPage()) }}" aria-label="Page {{ $students->lastPage() }}">{{ $students->lastPage() }}</a>
                                @endif

                                @if ($students->hasMorePages())
                                    <a class="student-pagination-control" href="{{ $students->nextPageUrl() }}" rel="next">Next</a>
                                @else
                                    <span class="student-pagination-control is-disabled" aria-disabled="true">Next</span>
                                @endif
                            </div>
                        </nav>
                    @endif
                </div>
            </section>

            <aside class="student-form-card" aria-labelledby="registrar-access-title">
                <span class="form-card-kicker">REGISTRAR ACCESS</span>
                <h2 id="registrar-access-title">Read-only student records</h2>
                <p>Review the official checklist for each student. Course grades are shown only after a teacher submits them.</p>
                <div class="registrar-readonly-summary">
                    <div>
                        <span>Grade visibility</span>
                        <strong>Submitted courses only</strong>
                    </div>
                    <div>
                        <span>Official programs</span>
                        <strong>{{ count($programOptions) }} curricula</strong>
                    </div>
                    <div>
                        <span>School year</span>
                        <strong>Based on the student’s course record</strong>
                    </div>
                </div>
            </aside>
        </div>
        <dialog class="app-modal bottom-sheet" id="assign-student-section" aria-labelledby="assign-student-section-title">
            <div class="modal-header">
                <div>
                    <span class="eyebrow">STUDENT ASSIGNMENT</span>
                    <h2 id="assign-student-section-title">Assign student to a course section</h2>
                    <p class="muted">Choose a student and an existing section already created in Teacher records.</p>
                </div>
                <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
            </div>
            <form method="POST" action="{{ route('registrar.checklist.assign') }}" class="modal-content">
                @csrf
                <label data-searchable-student data-student-search-url="{{ route('registrar.checklist.students.search') }}">
                    <span>Student</span>
                    <input class="select-input student-combobox-input" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="student-combobox-options" placeholder="Type to search students" autocomplete="off" required>
                    <input type="hidden" name="student_id">
                    <div id="student-combobox-options" class="student-combobox-options" role="listbox" hidden>
                    </div>
                </label>
                <label>
                    <span>Teacher course section</span>
                    <select class="select-input" name="course_id" data-assignment-course-select required>
                        <option value="">Select a course section</option>
                        @foreach ($teacherCourses as $teacherCourse)
                            <option
                                value="{{ $teacherCourse->id }}"
                                data-course-code="{{ $teacherCourse->course_code }}"
                                data-default-label="{{ $teacherCourse->course_code }} - {{ $teacherCourse->course_title }} · {{ $teacherCourse->section }} · {{ $teacherCourse->teacher?->name }}"
                            >
                                {{ $teacherCourse->course_code }} - {{ $teacherCourse->course_title }} · {{ $teacherCourse->section }} · {{ $teacherCourse->teacher?->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <p class="muted" data-assignment-hint role="status">Select a student to see their assigned subjects. Subjects they already have will be disabled.</p>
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
    </main>
@endsection
