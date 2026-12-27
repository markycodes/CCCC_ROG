@extends('layouts.app')

@section('title', 'Students')
@section('eyebrow', 'Students')

@section('content')
    <div class="students-page">
        <header class="students-page-header">
            <div>
                <span class="students-eyebrow">CLASS ROSTER</span>
                <h1>Student records</h1>
                <p>Review and update students in {{ $course->course_code }} · {{ $course->section }}.</p>
            </div>
            <div class="students-total-card" aria-label="{{ $courseStudentCount }} students in this class">
                <strong>{{ $courseStudentCount }}</strong>
                <span>students in this class</span>
            </div>
        </header>

        <div class="students-page-layout">
            <section class="panel student-directory-panel" aria-labelledby="student-directory-title">
                <div class="student-directory-heading">
                    <div>
                        <h2 id="student-directory-title">Student directory</h2>
                        <p>Search your class roster by name or student number, or filter by program.</p>
                    </div>
                    <div class="teacher-student-directory-actions">
                        <div class="student-view-toggle" role="group" aria-label="Student directory view">
                            <button class="student-view-button" type="button" data-teacher-student-view="card" aria-label="Card view" aria-pressed="true" title="Card view">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>
                            </button>
                            <button class="student-view-button" type="button" data-teacher-student-view="list" aria-label="List view" aria-pressed="false" title="List view">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"></path><circle cx="3.5" cy="6" r=".5"></circle><circle cx="3.5" cy="12" r=".5"></circle><circle cx="3.5" cy="18" r=".5"></circle></svg>
                            </button>
                        </div>
                        <span class="students-result-count">{{ $students->total() }} {{ $students->total() === 1 ? 'student' : 'students' }}</span>
                    </div>
                </div>

                <form method="GET" action="{{ route('students.index') }}" class="students-directory-filters">
                    <label class="students-filter-field students-search-field">
                        <span>Find a student</span>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Name or student number" aria-label="Search by name or student number">
                    </label>
                    <label class="students-filter-field">
                        <span>Program</span>
                        <select name="program" aria-label="Filter by program">
                            <option value="">All programs</option>
                            @foreach ($programOptions as $program => $programName)
                                <option value="{{ $program }}" @selected($filterProgram === $program)>{{ $programName }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="students-filter-field">
                        <span>Sort by</span>
                        <select name="sort" aria-label="Sort students">
                            <option value="name" @selected($sort === 'name')>Name (A–Z)</option>
                            <option value="student_number" @selected($sort === 'student_number')>Student number</option>
                        </select>
                    </label>
                    <div class="students-filter-actions">
                        <button class="button button-primary" type="submit">Apply filters</button>
                        @if ($search !== '' || $filterProgram !== '' || $sort !== 'name')
                            <a class="students-clear-filters" href="{{ route('students.index') }}">Clear filters</a>
                        @endif
                    </div>
                </form>

                @if ($students->isNotEmpty())
                    <div class="student-directory-grid">
                        @foreach ($students as $student)
                            @php
                                $scoreProgress = $assessmentCount > 0
                                    ? min(100, (int) round(($student->scores_count / $assessmentCount) * 100))
                                    : 0;
                            @endphp
                            <article class="student-directory-card">
                                <a class="student-card-main" href="{{ route('students.edit', $student) }}">
                                    <span class="student-card-avatar">{{ strtoupper(substr($student->first_name, 0, 1)) }}</span>
                                    <span class="student-card-copy">
                                        <strong>{{ $student->fullName() }}</strong>
                                        <small>{{ $student->student_number }} <span aria-hidden="true">·</span> {{ $student->program ?? 'Program not set' }}</small>
                                    </span>
                                    <span class="student-card-arrow" aria-hidden="true">→</span>
                                </a>
                                <div class="student-card-status">
                                    <span class="status-pill {{ $student->status === 'active' ? 'status-success' : 'status-muted' }}">{{ strtoupper($student->status) }}</span>
                                    <span>{{ $course->section }}</span>
                                </div>
                                <div class="student-score-progress" aria-label="{{ $student->scores_count }} of {{ $assessmentCount }} assessments scored">
                                    <span class="student-score-progress-track"><span style="width: {{ $scoreProgress }}%"></span></span>
                                    <small>{{ $student->scores_count }} of {{ $assessmentCount }} assessments scored</small>
                                </div>
                                <div class="student-card-actions">
                                    @if ($course->grades_submitted_at === null)
                                        <form method="POST" action="{{ route('students.status', $student) }}" class="student-status-form">
                                            @csrf
                                            @method('PATCH')
                                            <label class="sr-only" for="student-status-{{ $student->id }}">Enrollment status for {{ $student->fullName() }}</label>
                                            <select id="student-status-{{ $student->id }}" class="select-input" name="status">
                                                <option value="active" @selected($student->status === 'active')>Active</option>
                                                <option value="dropped" @selected($student->status === 'dropped')>Dropped</option>
                                                <option value="loa" @selected($student->status === 'loa')>LOA</option>
                                            </select>
                                            <button class="button button-small button-light" type="submit">Save</button>
                                        </form>
                                    @else
                                        <span class="student-roster-locked">Roster locked</span>
                                    @endif
                                    <a class="student-edit-link" href="{{ route('students.edit', $student) }}">Edit details</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="students-empty-state">
                        <strong>{{ $courseStudentCount === 0 ? 'No students in this class yet' : 'No students match these filters' }}</strong>
                        <p>{{ $courseStudentCount === 0 ? 'Add a student to start building this class roster.' : 'Try a different search or program, or clear your filters.' }}</p>
                        @if ($search !== '' || $filterProgram !== '' || $sort !== 'name')
                            <a class="students-clear-filters" href="{{ route('students.index') }}">Clear filters</a>
                        @endif
                    </div>
                @endif

                @if ($students->hasPages())
                    <div class="students-pagination">
                        <span>Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }} students</span>
                        <div class="pagination-wrap">{{ $students->links() }}</div>
                    </div>
                @endif
            </section>

            <aside class="panel student-create-panel" aria-labelledby="student-create-title">
                <span class="students-eyebrow">NEW RECORD</span>
                <h2 id="student-create-title">Add a student</h2>
                <p class="student-create-intro">Enter the student details to add them to this class.</p>

                @if ($course->grades_submitted_at !== null)
                    <p class="student-roster-locked-note">The roster is locked because grades have been submitted.</p>
                @else
                    <form id="student-create-form" class="student-create-form" method="POST" action="{{ route('students.store') }}">
                        @csrf
                        @include('partials.modal-errors')
                        <label for="student-number">Student number</label>
                        <input class="text-input" id="student-number" name="student_number" value="{{ old('student_number') }}" placeholder="e.g. 2026003000" required>
                        <label for="student-program">Program</label>
                        <select class="select-input" id="student-program" name="program" required>
                            <option value="">Select a program</option>
                            @foreach ($programOptions as $program => $programName)
                                <option value="{{ $program }}" @selected(old('program') === $program)>{{ $programName }}</option>
                            @endforeach
                        </select>
                        <label for="student-last-name">Last name</label>
                        <input class="text-input" id="student-last-name" name="last_name" value="{{ old('last_name') }}" placeholder="Last name" required>
                        <label for="student-first-name">First name</label>
                        <input class="text-input" id="student-first-name" name="first_name" value="{{ old('first_name') }}" placeholder="First name" required>
                        <label for="student-middle-initial">Middle initial <span>Optional</span></label>
                        <input class="text-input" id="student-middle-initial" name="middle_initial" value="{{ old('middle_initial') }}" placeholder="Middle initial">
                        <button class="button button-primary" type="submit">Add student</button>
                    </form>
                @endif
            </aside>
        </div>

    </div>
@endsection
