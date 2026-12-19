<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student checklist') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/student-checklist.css') }}?v={{ filemtime(public_path('css/student-checklist.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/claude-amber.css') }}?v={{ filemtime(public_path('css/claude-amber.css')) }}">
    <link rel="icon" href="{{ asset('assets/img/cccc.png') }}" type="image/png">
    <script src="{{ asset('js/theme-toggle.js') }}"></script>
</head>
<body class="portal-body registrar-checklist-page" @yield('body-attributes')>
    <header class="topbar">
        <a class="brand" href="{{ route('registrar.checklist.index') }}" aria-label="Registrar student checklist">
            <img class="college-logo" src="{{ asset('assets/img/cccc.png') }}" width="45" height="47" alt="">
            <span class="brand-copy">
                <strong>CCCC</strong>
                <span>CATBALOGAN CITY COMMUNITY COLLEGE</span>
            </span>
        </a>
        <button class="checklist-menu-toggle" type="button" data-checklist-menu-toggle aria-label="Open navigation menu" aria-expanded="false" aria-controls="checklist-mobile-menu">
            <span></span><span></span><span></span>
        </button>
        <div class="topbar-right" id="checklist-mobile-menu">
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                <svg class="theme-toggle-icon theme-toggle-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
                </svg>
                <svg class="theme-toggle-icon theme-toggle-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"></path>
                </svg>
            </button>
            @if (request()->routeIs('registrar.checklist.show'))
                <a class="topbar-link" href="{{ route('registrar.checklist.index') }}"><span aria-hidden="true">←</span> All students</a>
            @else
                <a class="topbar-link {{ request()->routeIs('registrar.checklist.*') ? 'is-active' : '' }}" href="{{ route('registrar.checklist.index') }}" @if (request()->routeIs('registrar.checklist.*')) aria-current="page" @endif>Student checklist</a>
            @endif
            <a class="topbar-link {{ request()->routeIs('registrar.gwa.*') ? 'is-active' : '' }}" href="{{ route('registrar.gwa.index') }}" @if (request()->routeIs('registrar.gwa.*')) aria-current="page" @endif>Compute GWA</a>
            <span class="account-name">Registrar · {{ auth()->user()->name }}</span>
            <form class="logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-button" type="submit"><span aria-hidden="true">↪</span> Sign out</button>
            </form>
        </div>
    </header>

    @yield('content')
    <script src="{{ asset('js/registrar-checklist.js') }}?v={{ filemtime(public_path('js/registrar-checklist.js')) }}" defer></script>
</body>
</html>
