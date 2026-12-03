<?php

namespace App\Notifications\Concerns;

trait BroadcastsAsDatabase
{
    public function toBroadcast(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
