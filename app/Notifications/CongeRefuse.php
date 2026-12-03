<?php

namespace App\Notifications;

use App\Models\Conge;
use App\Notifications\Concerns\BroadcastsAsDatabase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

class CongeRefuse extends Notification implements ShouldBroadcast
{
    use Queueable, BroadcastsAsDatabase;

    public function __construct(
        public Conge $conge,
        public string $motif = '',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase(object $notifiable): array
    {
        $employe = $this->conge->employe;
        $data = [
            'type' => 'conge_refuse',
            'title' => 'Congé refusé',
            'message' => "Votre congé {$this->conge->type} du {$this->conge->date_debut->format('d/m/Y')} au {$this->conge->date_fin->format('d/m/Y')} a été refusé.",
            'url' => "/conges?highlight={$this->conge->id}",
            'conge_id' => $this->conge->id,
            'employe_nom' => $employe?->full_name ?? 'N/A',
            'type_conge' => $this->conge->type,
            'date_debut' => $this->conge->date_debut->format('d/m/Y'),
            'date_fin' => $this->conge->date_fin->format('d/m/Y'),
            'duree' => $this->conge->duree,
        ];
        if ($this->motif) {
            $data['motif'] = $this->motif;
            $data['message'] .= " Motif : {$this->motif}.";
        }
        return $data;
    }
}
