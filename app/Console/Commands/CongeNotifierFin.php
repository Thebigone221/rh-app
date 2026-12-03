<?php

namespace App\Console\Commands;

use App\Models\Conge;
use App\Notifications\CongeFinProche;
use Illuminate\Console\Command;

class CongeNotifierFin extends Command
{
    protected $signature = 'conge:notifier-fin';
    protected $description = 'Notifie les employés dont le congé se termine aujourd\'hui';

    public function handle(): void
    {
        $count = 0;

        $today = now()->startOfDay();
        $conges = Conge::with('employe.user')
            ->where('statut', 'approuve')
            ->whereDate('date_fin', $today)
            ->get();

        foreach ($conges as $conge) {
            $user = $conge->employe->user;
            if ($user) {
                $user->notify(new CongeFinProche($conge));
                $count++;
            }
        }

        $this->info("{$count} notification(s) de fin de congé envoyée(s).");
    }
}
