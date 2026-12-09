<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class TransactionNotification extends Notification
{
    public function __construct(
        public string $event,
        public string $title,
        public string $message,
        public string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
