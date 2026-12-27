<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset password · {{ config('app.name') }}</title>
    @include('partials.favicon')
    <script src="{{ asset('js/theme-toggle.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/css/professional-polish.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/professional-polish.css') }}?v={{ filemtime(public_path('css/professional-polish.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/dark-mode.css') }}?v={{ filemtime(public_path('css/dark-mode.css')) }}">
</head>
<body class="login-page">
    @include('layouts.partials.theme-toggle', ['class' => 'login-theme-toggle'])
    <main class="login-layout">
        <section class="login-art" style="--login-backdrop: url('{{ asset('assets/img/cccc-campus.jpg') }}')">
            <a class="brand login-brand" href="{{ route('login') }}">
                <img class="brand-logo" src="{{ asset('assets/img/cccc.png') }}" alt="Catbalogan City Community College logo">
                <span class="brand-copy"><strong>{{ config('app.name') }}</strong><small>CATBALOGAN CITY COMMUNITY COLLEGE</small></span>
            </a>
            <div class="login-art-copy">
                <span class="eyebrow light-eyebrow">Secure account recovery</span>
                <h1>Choose a new<br><em>password.</em></h1>
                <p>Use a strong password that you have not used for another account.</p>
            </div>
            <div class="login-art-bottom">
                <span>Secure classroom workspace</span>
                <span>Teacher &amp; admin access</span>
            </div>
            <div class="art-orb orb-one"></div><div class="art-orb orb-two"></div>
        </section>
        <section class="login-panel">
            <div class="login-form-wrap">
                <div class="login-mobile-brand"><img src="{{ asset('assets/img/cccc.png') }}" alt=""><strong>{{ config('app.name') }}</strong></div>
                <span class="eyebrow">Account recovery</span>
                <h2>Set a new password</h2>
                <p class="muted login-intro">Choose a password with at least 12 characters.</p>
                <form method="POST" action="{{ route('password.update') }}" class="form-stack">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <label class="field-label" for="email">Email address</label>
                    <input class="text-input" id="email" name="email" type="email" value="{{ old('email', $email) }}" placeholder="you@school.edu" autocomplete="email" required autofocus>
                    @error('email')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    <label class="field-label password-label" for="password">New password</label>
                    <input class="text-input" id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
                    @error('password')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    <label class="field-label password-label" for="password_confirmation">Confirm new password</label>
                    <input class="text-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                    <button class="button button-primary login-submit" type="submit">Update password <span aria-hidden="true">→</span></button>
                </form>
                <p class="login-back"><a href="{{ route('login') }}">Back to sign in</a></p>
            </div>
            <div class="login-footer">A private workspace for your class records.</div>
        </section>
    </main>
    <x-alert-dialog />
</body>
</html>
