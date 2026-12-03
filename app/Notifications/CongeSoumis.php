<?php

namespace App\Notifications;

use App\Models\Conge;
use App\Notifications\Concerns\BroadcastsAsDatabase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CongeSoumis extends Notification implements ShouldBroadcast
{
    use Queueable, BroadcastsAsDatabase;

    public function __construct(public Conge $conge) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'conge_soumis',
            'title' => 'Nouvelle demande de congé',
            'message' => "{$this->conge->employe->full_name} a soumis une demande de {$this->conge->type} du {$this->conge->date_debut->format('d/m/Y')} au {$this->conge->date_fin->format('d/m/Y')}.",
            'url' => "/conges?highlight={$this->conge->id}",
            'conge_id' => $this->conge->id,
            'employe_nom' => $this->conge->employe->full_name,
            'type_conge' => $this->conge->type,
            'date_debut' => $this->conge->date_debut->format('d/m/Y'),
            'date_fin' => $this->conge->date_fin->format('d/m/Y'),
            'duree' => $this->conge->duree,
        ];
    }
}
