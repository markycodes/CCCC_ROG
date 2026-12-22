<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student checklist') · {{ config('app.name') }}</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/student-checklist.css') }}?v={{ filemtime(public_path('css/student-checklist.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/claude-amber.css') }}?v={{ md5_file(public_path('css/claude-amber.css')) }}">
    <script src="{{ asset('js/theme-toggle.js') }}"></script>
</head>
<body class="portal-body registrar-checklist-page @yield('body-classes')" @yield('body-attributes')>
    <div class="app-shell">
        @include('layouts.partials.registrar-sidebar')
        <div class="mobile-scrim" data-close-menu></div>
        <div class="main-shell">
            <header class="topbar">
                <button class="icon-button menu-button" type="button" data-toggle-menu aria-label="Open menu">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="breadcrumb">
                    <span>Read-only oversight</span>
                    <span class="crumb-divider">/</span>
                    <strong>{{ request()->routeIs('registrar.checklist.index') ? 'Student records' : 'Student checklist' }}</strong>
                </div>
                <div class="topbar-right">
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
                        <a class="topbar-link is-active" href="{{ route('registrar.checklist.index') }}"><span aria-hidden="true">←</span> All students</a>
                    @endif
                </div>
            </header>

            @yield('content')
        </div>
    </div>
</body>
</html>
