@php
    $quickSearchAction = auth()->user()->isTeacher()
        ? route('students.index')
        : (auth()->user()->isRegistrar()
            ? route('registrar.checklist.index')
            : (auth()->user()->isAdmin()
                ? route('admin.teachers.index')
                : route('oversight.dashboard')));
    $quickSearchPlaceholder = auth()->user()->isTeacher() || auth()->user()->isRegistrar()
        ? 'Search students'
        : 'Search teachers or courses';
@endphp

<details class="topbar-quick-search" open data-quick-search>
    <summary class="topbar-quick-search-toggle" aria-label="Open quick search" title="Quick search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
    </summary>
    <form class="search-form topbar-quick-search-form" method="GET" action="{{ $quickSearchAction }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
        <input type="search" name="q" placeholder="{{ $quickSearchPlaceholder }}" aria-label="Quick search" autocomplete="off">
    </form>
</details>
