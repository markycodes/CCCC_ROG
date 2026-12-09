@extends('layouts.app')

@section('title', 'Students')
@section('eyebrow', 'Students')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">YOUR CLASS ROSTER</span><h1>Students</h1><p class="muted">Keep your class list organized and up to date.</p></div>
        <button type="button" class="button button-dark" data-open-modal="add-student" aria-controls="add-student" aria-haspopup="dialog"><span class="button-plus">＋</span> Add student</button>
    </section>
    <dialog class="app-modal" id="add-student" aria-labelledby="student-modal-title" @if ($errors->hasAny(['student_number', 'program', 'last_name', 'first_name', 'middle_initial'])) data-auto-open @endif>
        <div class="modal-header">
            <div><span class="eyebrow">CLASS ROSTER</span><h2 id="student-modal-title">Add a student</h2><p class="muted">Enter the student’s roster details.</p></div>
            <button type="button" class="modal-close" data-close-modal aria-label="Close dialog">×</button>
        </div>
        <form class="student-add-form modal-content" method="POST" action="{{ route('students.store') }}">
            @csrf
            @include('partials.modal-errors')
            <label><span>Student number</span><input class="text-input" name="student_number" value="{{ old('student_number') }}" placeholder="e.g. 2026003000" required></label>
            <label><span>Program</span><select class="select-input" name="program" required>
                <option value="">Select a program</option>
                @foreach ($programOptions as $program => $programName)
                    <option value="{{ $program }}" @selected(old('program') === $program)>{{ $programName }}</option>
                @endforeach
            </select></label>
            <label><span>Last name</span><input class="text-input" name="last_name" value="{{ old('last_name') }}" placeholder="Last name" required></label>
            <label><span>First name</span><input class="text-input" name="first_name" value="{{ old('first_name') }}" placeholder="First name" required></label>
            <label><span>Middle initial</span><input class="text-input" name="middle_initial" value="{{ old('middle_initial') }}" placeholder="Optional"></label>
            <div class="modal-actions"><button class="button button-light" type="button" data-close-modal>Cancel</button><button class="button button-primary" type="submit">Add to roster</button></div>
        </form>
    </dialog>
    <section class="panel">
        <div class="panel-toolbar">
            <div><strong class="panel-title">Class roster</strong><span class="record-count">{{ $students->total() }} students</span></div>
            <form method="GET" action="{{ route('students.index') }}" class="search-form">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name or student no.">
                @if ($search !== '')<a href="{{ route('students.index') }}" class="search-clear" aria-label="Clear search">×</a>@endif
            </form>
        </div>
        <div class="table-wrap">
            <table class="data-table" data-server-table>
                <thead><tr><th>STUDENT</th><th>STUDENT NO.</th><th>PROGRAM</th><th>MIDDLE INITIAL</th><th>STATUS</th><th>UPDATE STATUS</th><th></th></tr></thead>
                <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td><div class="student-cell"><span class="student-avatar">{{ strtoupper(substr($student->first_name, 0, 1).substr($student->last_name, 0, 1)) }}</span><span><strong>{{ $student->last_name }}, {{ $student->first_name }}</strong><small>Enrolled in {{ $course->section }}</small></span></div></td>
                        <td class="mono">{{ $student->student_number }}</td>
                        <td>{{ $student->program ?? '—' }}</td>
                        <td>{{ $student->middle_initial ?: '—' }}</td>
                        <td><span class="status-pill {{ $student->status === 'active' ? 'status-success' : 'status-muted' }}">{{ strtoupper($student->status) }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('students.status', $student) }}" class="inline-status-form">
                                @csrf @method('PATCH')
                                <select class="select-input status-select" name="status" aria-label="Status for {{ $student->first_name }} {{ $student->last_name }}">
                                    <option value="active" @selected($student->status === 'active')>Active</option>
                                    <option value="dropped" @selected($student->status === 'dropped')>Dropped</option>
                                    <option value="loa" @selected($student->status === 'loa')>LOA</option>
                                </select>
                                <button class="button button-small button-light" type="submit">Save</button>
                            </form>
                        </td>
                        <td><a class="button button-small button-light" href="{{ route('students.edit', $student) }}">Edit details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No students match “{{ $search }}”. Try another search or add a new student.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($students->hasPages())<div class="pagination-wrap">{{ $students->links() }}</div>@endif
    </section>
@endsection
