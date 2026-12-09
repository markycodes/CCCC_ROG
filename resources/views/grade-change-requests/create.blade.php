@extends('layouts.app')

@section('title', 'Request grade changes')
@section('eyebrow', 'Grade changes')

@section('content')
    <section class="page-heading-row">
        <div>
            <span class="eyebrow">GRADE APPROVAL WORKFLOW</span>
            <h1>Request grade changes</h1>
            <p class="muted">{{ $course->course_code }} · {{ $course->course_title }} · {{ $course->section }}</p>
        </div>
        <a class="button button-light" href="{{ route('assessments.index') }}">← Assessments</a>
    </section>

    @if ($activeChangeRequest)
        <section class="panel admin-form-section">
            <h2>Request already in progress</h2>
            <p class="muted">A {{ str_replace('_', ' ', $activeChangeRequest->status) }} request must be completed before you can submit another one.</p>
        </section>
    @elseif ($students->isEmpty())
        <section class="panel empty-state roomy-empty">There are no students in this course to include in a grade change request.</section>
    @else
        <form method="POST" action="{{ route('grade-change-requests.store') }}">
            @csrf
            <section class="panel admin-form-section">
                <div class="admin-form-heading">
                    <span class="admin-step">01</span>
                    <div><strong>Select the affected students</strong><small>The approved IDs can be edited once in each assessment in this course.</small></div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>SELECT</th><th>STUDENT ID</th><th>STUDENT</th></tr></thead>
                        <tbody>
                        @foreach ($students as $student)
                            <tr>
                                <td><input type="checkbox" name="student_ids[]" value="{{ $student->id }}" @checked(in_array($student->id, (array) old('student_ids', []), true)) aria-label="Select {{ $student->student_number }}"></td>
                                <td class="mono">{{ $student->student_number }}</td>
                                <td>{{ $student->last_name }}, {{ $student->first_name }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="score-footer">
                    <span>The request goes to any Dean first. After Dean approval, MIS provides the final approval.</span>
                    <button class="button button-primary" type="submit">Send request <span>→</span></button>
                </div>
            </section>
        </form>
    @endif
@endsection
