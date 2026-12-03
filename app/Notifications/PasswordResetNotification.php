<?php

namespace App\Notifications;

use App\Notifications\Channels\PhpMailerChannel;
use Illuminate\Notifications\Notification;

class PasswordResetNotification extends Notification
{
    public function __construct(public readonly string $token) {}

    public function via(object $notifiable): array
    {
        return [PhpMailerChannel::class];
    }
}
