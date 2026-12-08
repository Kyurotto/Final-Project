<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdminSecurityActivity extends Notification
{
    use Queueable;

    public function __construct(
        public string $actor,
        public string $resource,
        public string $outcome,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->outcome === 'denied' ? 'Denied access attempt' : 'User accessed a protected area',
            'actor' => $this->actor,
            'resource' => $this->resource,
            'outcome' => $this->outcome,
            'url' => route('ethicsguard.reports'),
        ];
    }
}
