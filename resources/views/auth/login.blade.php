<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · {{ config('app.name') }}</title>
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
                <span class="eyebrow light-eyebrow">A clearer view of every class</span>
                <h1>Thoughtful teaching.<br><em>Clear progress.</em></h1>
                <p>Your course roster, attendance, assessments, and grades — together in one calm workspace.</p>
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
                @if (session('status'))
                    <x-alert variant="default" title="Status update" role="status" class="login-status">
                        {{ session('status') }}
                    </x-alert>
                @endif
                <span class="eyebrow">Secure access</span>
                <h2>Welcome back</h2>
                <p class="muted login-intro">Sign in to continue to your workspace.</p>
                <form method="POST" action="{{ route('login.store') }}" class="form-stack">
                    @csrf
                    <label class="field-label" for="email">Email address</label>
                    <input class="text-input" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@school.edu" autocomplete="username" required autofocus>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                    <label class="field-label password-label" for="password">Password</label>
                    <div class="relative">
                        <input class="text-input password-toggle-input" id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-slate-600 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2" type="button" data-toggle-password aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                    <div class="forgot-password-row"><a href="{{ route('password.request') }}">Forgot your password?</a></div>
                    @if ($turnstileEnabled)
                        <div class="turnstile-field mt-5">
                            <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-action="login" data-size="flexible"></div>
                            @error('cf-turnstile-response')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                        </div>
                    @endif
                    <label class="remember-row"><input type="checkbox" name="remember" value="1"><span>Keep me signed in</span></label>
                    <button class="button button-primary login-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
                </form>
                <div class="login-help"><span class="help-dot"></span> Accounts are created by your gradebook administrator. Contact them if you need access.</div>
            </div>
            <div class="login-footer">A private workspace for your class records.</div>
        </section>
    </main>
    <x-alert-dialog />
    @if ($turnstileEnabled)
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</body>
</html>
