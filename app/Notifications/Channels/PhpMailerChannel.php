<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\PasswordResetNotification;
use App\Services\PhpMailerPasswordResetSender;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;

class PhpMailerChannel
{
    public function __construct(private PhpMailerPasswordResetSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notification instanceof PasswordResetNotification) {
            throw new InvalidArgumentException('The PHPMailer reset channel only supports user password reset notifications.');
        }

        $this->sender->send($notifiable, $notification->token);
    }
}
