@extends('layouts.registrar-checklist')

@section('title', 'Student checklist')

@section('content')
    <main id="home" class="page-shell">
        <section class="welcome-row" aria-labelledby="welcome-title">
            <div class="welcome-copy">
                <div class="eyebrow"><span class="eyebrow-line"></span> REGISTRAR WORKSPACE <span class="eyebrow-year">STUDENT RECORDS</span></div>
                <h1 id="welcome-title">Student course<br><span>checklist.</span></h1>
                <p class="welcome-intro">Review each student’s curriculum and submitted grades. Grades remain hidden until a teacher submits the course results.</p>
            </div>
            <aside class="student-curriculum-summary">
                <span>OFFICIAL CURRICULA</span>
                <strong>{{ count($programOptions) }} programs</strong>
                @foreach ($programOptions as $program => $programName)
                    <div><span>{{ $program }}</span><strong>{{ $programName }}</strong></div>
                @endforeach
            </aside>
        </section>

        <section class="curriculum-section" aria-labelledby="students-title">
            <div class="curriculum-heading">
                <div>
                    <div class="eyebrow"><span class="eyebrow-line"></span> STUDENT RECORDS</div>
                    <h2 id="students-title">Find a student</h2>
                    <p class="section-subtitle">{{ $students->total() }} student records</p>
                </div>
                <form method="GET" action="{{ route('registrar.checklist.index') }}" class="search-box">
                    <span class="search-icon" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="none"><circle cx="8.8" cy="8.8" r="5.6" stroke="currentColor" stroke-width="1.6"/><path d="m13 13 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    </span>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Find name or student number" aria-label="Find a student">
                    <button class="primary-link" type="submit">Search</button>
                </form>
            </div>

            <nav class="student-switcher-list" aria-label="Students">
                @forelse ($students as $student)
                    @php($programName = $programOptions[$student->program] ?? null)
                    <article class="student-switcher-item">
                        <span class="student-switcher-avatar" aria-hidden="true">{{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}</span>
                        <span class="student-switcher-copy">
                            <strong>{{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_initial }}</strong>
                            <span>{{ $student->student_number }}</span>
                            <span>{{ $programName ?? 'Program not assigned' }} · {{ $student->course?->section ?? 'No course record' }}</span>
                        </span>
                        @if ($programName)
                            <a class="student-switcher-arrow" href="{{ route('registrar.checklist.show', $student) }}" aria-label="Open checklist for {{ $student->fullName() }}">View checklist →</a>
                        @else
                            <span class="student-switcher-arrow" aria-label="Program must be assigned by a teacher">Program needed</span>
                        @endif
                    </article>
                @empty
                    <p class="student-switcher-empty">No students match “{{ $search }}”. Try another search.</p>
                @endforelse
            </nav>

            @if ($students->hasPages())
                <div class="pagination-wrap">{{ $students->links() }}</div>
            @endif
        </section>

        <footer class="page-footer">
            <a class="footer-brand" href="{{ route('registrar.checklist.index') }}"><span class="footer-mark" aria-hidden="true">CCCC</span> Registrar records</a>
            <span>Read-only checklist · Submitted course grades only</span>
            <a href="#home" class="back-to-top">Back to top ↑</a>
        </footer>
    </main>
@endsection
