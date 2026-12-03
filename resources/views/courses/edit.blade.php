@extends('layouts.app')

@section('title', 'Edit '.$course->course_code)
@section('eyebrow', 'My courses')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">TEACHER WORKSPACES</span><h1>Edit course</h1><p class="muted">Update the class details for {{ $course->course_code }}.</p></div>
        <a class="button button-light" href="{{ route('courses.index') }}">← My courses</a>
    </section>
    @include('courses._form', ['action' => route('courses.update', $course), 'course' => $course, 'editing' => true])
@endsection
