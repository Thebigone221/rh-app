<?php

namespace App\Notifications;

use App\Models\BulletinPaie;
use App\Notifications\Concerns\BroadcastsAsDatabase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

class BulletinDisponible extends Notification implements ShouldBroadcast
{
    use Queueable, BroadcastsAsDatabase;

    public function __construct(public BulletinPaie $bulletin) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase(object $notifiable): array
    {
        $employe = $this->bulletin->employe;
        return [
            'type' => 'bulletin',
            'title' => 'Bulletin de paie disponible',
            'message' => "Votre bulletin de paie pour {$this->bulletin->mois}/{$this->bulletin->annee} est disponible.",
            'url' => "/bulletins?highlight={$this->bulletin->id}",
            'bulletin_id' => $this->bulletin->id,
            'employe_nom' => $employe?->full_name ?? 'N/A',
            'mois' => $this->bulletin->mois,
            'annee' => $this->bulletin->annee,
            'net_a_payer' => $this->bulletin->net_a_payer,
        ];
    }
}
