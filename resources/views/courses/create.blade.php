@extends('layouts.app')

@section('title', 'Add course')
@section('eyebrow', 'My courses')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">TEACHER WORKSPACES</span><h1>Add a course</h1><p class="muted">Create a separate workspace for another class or section.</p></div>
        <a class="button button-light" href="{{ route('courses.index') }}">← My courses</a>
    </section>
    @include('courses._form', ['action' => route('courses.store'), 'course' => null, 'editing' => false])
@endsection
