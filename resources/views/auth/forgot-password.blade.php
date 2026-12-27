<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Forgot password · {{ config('app.name') }}</title>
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
                <span class="eyebrow light-eyebrow">Account recovery</span>
                <h1>Back to your<br><em>classroom workspace.</em></h1>
                <p>We’ll help you securely get back to your courses, attendance, assessments, and grades.</p>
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
                <h2>Forgot your password?</h2>
                <p class="muted login-intro">Enter your account email and we’ll send a password reset link if it matches an account.</p>
                @if (session('status'))
                    <x-alert variant="default" title="Status update" role="status" class="login-status">
                        {{ session('status') }}
                    </x-alert>
                @endif
                <form method="POST" action="{{ route('password.email') }}" class="form-stack">
                    @csrf
                    <label class="field-label" for="email">Email address</label>
                    <input class="text-input" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@school.edu" autocomplete="email" required autofocus>
                    @error('email')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    <button class="button button-primary login-submit mt-2" type="submit">Send reset link <span aria-hidden="true">→</span></button>
                </form>
                <p class="login-back"><a href="{{ route('login') }}">Back to sign in</a></p>
            </div>
            <div class="login-footer">A private workspace for your class records.</div>
        </section>
    </main>
    <x-alert-dialog />
</body>
</html>
