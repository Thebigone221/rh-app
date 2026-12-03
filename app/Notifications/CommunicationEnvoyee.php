<?php

namespace App\Notifications;

use App\Models\Communication;
use App\Notifications\Concerns\BroadcastsAsDatabase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

class CommunicationEnvoyee extends Notification implements ShouldBroadcast
{
    use Queueable, BroadcastsAsDatabase;

    public function __construct(public Communication $communication) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'communication',
            'title' => $this->communication->titre,
            'message' => mb_substr($this->communication->message, 0, 200),
            'url' => "/communication?highlight={$this->communication->id}",
            'communication_id' => $this->communication->id,
            'priorite' => $this->communication->priorite,
        ];
    }
}
