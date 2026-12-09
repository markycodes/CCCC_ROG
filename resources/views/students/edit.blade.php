@extends('layouts.app')

@section('title', 'Edit student')
@section('eyebrow', 'Students')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">CLASS ROSTER</span><h1>Edit student details</h1><p class="muted">Update the roster information for {{ $student->last_name }}, {{ $student->first_name }}.</p></div>
        <a class="button button-light" href="{{ route('students.index') }}">← Back to students</a>
    </section>
    <form method="POST" action="{{ route('students.update', $student) }}" class="admin-create-form">
        @csrf
        @method('PATCH')
        <section class="panel admin-form-section">
            <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>Student information</strong><small>These changes apply to {{ $course->section }} only.</small></div></div>
            <div class="admin-form-grid">
                <label><span>Student number</span><input class="text-input" name="student_number" value="{{ old('student_number', $student->student_number) }}" required></label>
                <label><span>Program</span><select class="select-input" name="program" required>
                    <option value="">Select a program</option>
                    @foreach ($programOptions as $program => $programName)
                        <option value="{{ $program }}" @selected(old('program', $student->program) === $program)>{{ $programName }}</option>
                    @endforeach
                </select></label>
                <label><span>Last name</span><input class="text-input" name="last_name" value="{{ old('last_name', $student->last_name) }}" required></label>
                <label><span>First name</span><input class="text-input" name="first_name" value="{{ old('first_name', $student->first_name) }}" required></label>
                <label><span>Middle initial</span><input class="text-input" name="middle_initial" value="{{ old('middle_initial', $student->middle_initial) }}"></label>
                <label><span>Status</span><select class="select-input" name="status" required>
                    <option value="active" @selected(old('status', $student->status) === 'active')>Active</option>
                    <option value="dropped" @selected(old('status', $student->status) === 'dropped')>Dropped</option>
                    <option value="loa" @selected(old('status', $student->status) === 'loa')>LOA</option>
                </select></label>
            </div>
        </section>
        <div class="admin-form-actions"><span>Existing scores and attendance remain linked to this student.</span><button class="button button-primary" type="submit">Save student <span>→</span></button></div>
    </form>
@endsection
