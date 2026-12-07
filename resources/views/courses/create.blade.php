@extends('layouts.app')

@section('title', 'Add class')
@section('eyebrow', 'My class')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">TEACHER WORKSPACES</span><h1>Add a class</h1><p class="muted">Create a separate workspace for another class or section.</p></div>
        <a class="button button-light" href="{{ route('courses.index') }}">← My class</a>
    </section>
    @include('courses._form', ['action' => route('courses.store'), 'course' => null, 'editing' => false])
@endsection
    