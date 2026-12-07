@extends('layouts.app')

@section('title', 'My classes')
@section('eyebrow', 'My classes')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">TEACHER WORKSPACES</span><h1>My class</h1><p class="muted">Add classes, update course details, and switch between separate gradebooks.</p></div>
        <button type="button" class="button button-dark" data-open-modal="add-course" aria-controls="add-course" aria-haspopup="dialog"><span class="button-plus">＋</span> Add class</button>
    </section>
    <dialog class="app-modal modal-wide" id="add-course" aria-labelledby="course-modal-title" @if (request()->boolean('create') || $errors->hasAny(['semester', 'academic_year', 'course_code', 'course_title', 'section', 'schedule', 'credits', 'room', 'department'])) data-auto-open @endif>
        <div class="modal-header">
            <div><span class="eyebrow">TEACHER WORKSPACES</span><h2 id="course-modal-title">Add a class</h2><p class="muted">Set up a separate workspace for this class.</p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
        </div>
        <div class="modal-content">
            @include('partials.modal-errors')
            @include('courses._form', ['action' => route('courses.store'), 'course' => null, 'editing' => false])
        </div>
    </dialog>
    <section class="panel">
        <div class="panel-toolbar"><div><strong class="panel-title">Your classes</strong><span class="record-count">{{ $courses->count() }} {{ \Illuminate\Support\Str::plural('course', $courses->count()) }}</span></div></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>SUBJECT/CODE</th><th>SECTION</th><th>TERM</th><th>STUDENTS</th><th>ASSESSMENTS</th><th></th></tr></thead>
                <tbody>
                @forelse ($courses as $course)
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($course->course_code, 0, 2)) }}</span><span><strong>{{ $course->course_code }}</strong><small>{{ $course->course_title }}</small></span></div></td>
                        <td>{{ $course->section }}</td>
                        <td>{{ $course->semester }} · {{ $course->academic_year }}</td>
                        <td>{{ $course->students_count }}</td>
                        <td>{{ $course->assessments_count }}</td>
                        <td><div class="table-actions">
                            @if ($activeCourse?->id === $course->id)
                                <span class="status-pill status-success">Active class</span>
                            @else
                                <form method="POST" action="{{ route('courses.activate') }}">@csrf<input type="hidden" name="course_id" value="{{ $course->id }}"><button class="button button-small button-light" type="submit">Switch to class</button></form>
                            @endif
                            <a class="button button-small button-light" href="{{ route('courses.edit', $course) }}">Edit details</a>
                        </div></td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="6">You have no classes yet. Add a course to start your gradebook.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
