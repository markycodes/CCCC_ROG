<?php

namespace App\View\Composers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationBellComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            $view->with([
                'headerNotifications' => collect(),
                'unreadNotificationCount' => 0,
            ]);

            return;
        }

        $view->with([
            'headerNotifications' => $user->notifications()->latest()->limit(8)->get(),
            'unreadNotificationCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
