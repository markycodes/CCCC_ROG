@props(['user'])

<span {{ $attributes->merge(['class' => 'user-avatar']) }} aria-hidden="true">
    @if ($user->profile_photo_path)
        <img class="user-avatar-image" src="{{ Storage::disk('public')->url($user->profile_photo_path) }}" alt="">
    @else
        <span class="user-avatar-initial">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
    @endif
</span>
