@props([
    'variant' => 'default',
    'title' => null,
    'role' => 'status',
    'dismissible' => false,
])

<div {{ $attributes->merge(['class' => 'alert-callout alert-callout--'.$variant, 'role' => $role]) }}>
    <svg class="alert-icon" viewBox="0 0 24 24" aria-hidden="true">
        @if ($variant === 'success')
            <circle cx="12" cy="12" r="10" />
            <path d="m9 12 2 2 4-4" />
        @elseif ($variant === 'destructive')
            <circle cx="12" cy="12" r="10" />
            <path d="M12 8v4" />
            <path d="M12 16h.01" />
        @else
            <circle cx="12" cy="12" r="10" />
            <path d="M12 16v-4" />
            <path d="M12 8h.01" />
        @endif
    </svg>
    <div class="alert-copy">
        @if ($title)
            <strong class="alert-title">{{ $title }}</strong>
        @endif
        <div class="alert-description">{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button class="alert-action flash-close" type="button" data-dismiss-flash aria-label="Dismiss alert">×</button>
    @endif
</div>
