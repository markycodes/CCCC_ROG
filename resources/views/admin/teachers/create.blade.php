@extends('layouts.app')

@section('title', 'Create teacher account')
@section('eyebrow', 'Create account')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">ACCOUNT MANAGEMENT</span><h1>Create a teacher account</h1><p class="muted">Set up sign-in details and assign the teacher’s course workspace.</p></div>
        <a class="button button-light" href="{{ route('admin.teachers.index') }}">← Teacher directory</a>
    </section>
    @include('admin.teachers._create-form')
@endsection
