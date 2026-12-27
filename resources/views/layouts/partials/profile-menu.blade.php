<div class="profile-menu" data-profile-menu>
    <button
        class="profile-menu-toggle"
        type="button"
        aria-label="Open account menu for {{ auth()->user()->name }}"
        title="Open account menu"
        aria-expanded="false"
        aria-controls="profile-menu-panel"
        aria-haspopup="true"
        data-profile-menu-toggle
    >
        <x-user-avatar :user="auth()->user()" class="topbar-avatar" />
        <span class="profile-menu-name">{{ auth()->user()->name }}</span>
        <svg class="profile-menu-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <section class="profile-menu-panel" id="profile-menu-panel" aria-label="Account menu" data-profile-menu-panel hidden>
        <div class="profile-menu-heading">
            <x-user-avatar :user="auth()->user()" class="profile-menu-avatar" />
            <div>
                <strong>{{ auth()->user()->name }}</strong>
                <span>{{ auth()->user()->email }}</span>
                <small>{{ auth()->user()->roleLabel(auth()->user()->activeRole()) }}</small>
            </div>
        </div>
        <a class="profile-menu-item" href="{{ route('profile.edit') }}">My account</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="profile-menu-item" type="submit">Log out</button>
        </form>
    </section>
</div>
