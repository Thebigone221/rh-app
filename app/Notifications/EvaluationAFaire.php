<?php

namespace App\Notifications;

use App\Models\Evaluation;
use App\Notifications\Concerns\BroadcastsAsDatabase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

class EvaluationAFaire extends Notification implements ShouldBroadcast
{
    use Queueable, BroadcastsAsDatabase;

    public function __construct(public Evaluation $evaluation) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'evaluation',
            'title' => 'Évaluation à consulter',
            'message' => "Une évaluation du {$this->evaluation->date->format('d/m/Y')} vous concernant est disponible.",
            'url' => "/employes/{$this->evaluation->employe_id}?tab=evaluations",
            'evaluation_id' => $this->evaluation->id,
            'employe_id' => $this->evaluation->employe_id,
            'score' => $this->evaluation->score,
            'date' => $this->evaluation->date->format('d/m/Y'),
        ];
    }
}
