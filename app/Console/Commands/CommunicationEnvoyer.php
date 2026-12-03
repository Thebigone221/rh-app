<?php

namespace App\Console\Commands;

use App\Models\Communication;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CommunicationEnvoyer extends Command
{
    protected $signature = 'communication:envoyer';
    protected $description = 'Envoie les communications programmées';

    public function handle(): void
    {
        $now = now();

        $communications = Communication::where('statut', 'programme')
            ->where('date_envoi', '<=', $now)
            ->get();

        $count = 0;
        foreach ($communications as $communication) {
            $destinataires = $communication->destinataires ?? ['Admin', 'RH', 'Manager', 'Employe'];

            $users = User::whereHas('roles', function ($q) use ($destinataires) {
                $q->whereIn('name', $destinataires);
            })->get();

            if ($users->isNotEmpty()) {
                Notification::send($users, new \App\Notifications\CommunicationEnvoyee($communication));
            }

            $communication->update(['statut' => 'envoye']);
            $count++;
        }

        $this->info("{$count} communication(s) envoyée(s).");
    }
}
