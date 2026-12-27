<div class="notification-bell" data-notification-bell>
    <button
        class="icon-button notification-toggle"
        type="button"
        aria-label="Notifications, {{ $unreadNotificationCount }} unread"
        aria-expanded="false"
        aria-controls="notification-panel"
        aria-haspopup="true"
        data-notification-toggle
    >
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
        @if ($unreadNotificationCount > 0)
            <span class="notification-badge" aria-hidden="true">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
        @endif
    </button>
    <section class="notification-panel" id="notification-panel" aria-label="Notifications" data-notification-panel hidden>
        <div class="notification-panel-heading">
            <div><strong>Notifications</strong><span>{{ $unreadNotificationCount }} unread</span></div>
            @if ($unreadNotificationCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="notification-mark-all" type="submit">Mark all read</button>
                </form>
            @endif
        </div>
        <div class="notification-list">
            @forelse ($headerNotifications as $headerNotification)
                <a class="notification-item {{ $headerNotification->read_at === null ? 'unread' : '' }}" href="{{ route('notifications.open', $headerNotification->id) }}">
                    <span class="notification-item-heading">
                        <strong>{{ $headerNotification->data['title'] ?? 'Transaction update' }}</strong>
                        <time datetime="{{ $headerNotification->created_at->toIso8601String() }}">{{ $headerNotification->created_at->diffForHumans() }}</time>
                    </span>
                    <span class="notification-item-message">{{ $headerNotification->data['message'] ?? '' }}</span>
                </a>
            @empty
                <p class="notification-empty">No notifications yet.</p>
            @endforelse
        </div>
    </section>
</div>
