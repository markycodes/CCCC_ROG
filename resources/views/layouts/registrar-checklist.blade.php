<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student checklist') · {{ config('app.name') }}</title>
    @include('partials.favicon')
    <script src="{{ asset('js/theme-toggle.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/css/professional-polish.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/student-checklist.css') }}?v={{ filemtime(public_path('css/student-checklist.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/claude-amber.css') }}?v={{ md5_file(public_path('css/claude-amber.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/professional-polish.css') }}?v={{ filemtime(public_path('css/professional-polish.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/dark-mode.css') }}?v={{ filemtime(public_path('css/dark-mode.css')) }}">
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
                    @include('layouts.partials.quick-search')
                    @include('layouts.partials.notification-bell')
                    @include('layouts.partials.theme-toggle')
                    @if (request()->routeIs('registrar.checklist.show'))
                        <a class="topbar-link is-active" href="{{ route('registrar.checklist.index') }}"><span aria-hidden="true">←</span> All students</a>
                    @endif
                    @include('layouts.partials.profile-menu')
                </div>
            </header>

            @yield('content')
        </div>
    </div>
    @include('partials.manta-assistant')
</body>
</html>
