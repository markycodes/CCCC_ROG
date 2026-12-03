@extends('layouts.app')

@section('title', 'My account')
@section('eyebrow', 'My account')

@section('content')
    <section class="page-heading-row">
        <div><span class="eyebrow">TEACHER ACCOUNT</span><h1>My account</h1><p class="muted">Update your name, sign-in email, or password.</p></div>
    </section>
    <form method="POST" action="{{ route('profile.update') }}" class="admin-create-form">
        @csrf
        @method('PATCH')
        <section class="panel admin-form-section">
            <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>Account details</strong><small>Leave password fields blank to keep your current password.</small></div></div>
            <div class="admin-form-grid">
                <label><span>Full name</span><input class="text-input" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required></label>
                <label><span>Email address</span><input class="text-input" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required></label>
                <label><span>New password</span><input class="text-input" name="password" type="password" minlength="12" autocomplete="new-password" placeholder="Optional · at least 12 characters"></label>
                <label><span>Confirm new password</span><input class="text-input" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" placeholder="Only if changing the password"></label>
            </div>
        </section>
        <div class="admin-form-actions"><span>Your teacher role and class data remain unchanged.</span><button class="button button-primary" type="submit">Save account <span>→</span></button></div>
    </form>
@endsection
