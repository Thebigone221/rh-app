<?php

namespace App\Notifications;

use App\Models\Conge;
use App\Notifications\Concerns\BroadcastsAsDatabase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

class CongeFinProche extends Notification implements ShouldBroadcast
{
    use Queueable, BroadcastsAsDatabase;

    public function __construct(public Conge $conge) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase(object $notifiable): array
    {
        $employe = $this->conge->employe;
        return [
            'type' => 'conge_fin',
            'title' => 'Fin de congé',
            'message' => "Votre congé {$this->conge->type} se termine aujourd'hui ({$this->conge->date_fin->format('d/m/Y')}). Vous n'êtes plus en congé.",
            'url' => "/conges?highlight={$this->conge->id}",
            'conge_id' => $this->conge->id,
            'employe_nom' => $employe?->full_name ?? 'N/A',
            'type_conge' => $this->conge->type,
            'date_fin' => $this->conge->date_fin->format('d/m/Y'),
            'duree' => $this->conge->duree,
        ];
    }
}
