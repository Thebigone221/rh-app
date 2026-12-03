<?php

namespace App\Console\Commands;

use App\Services\CongeBalanceService;
use Illuminate\Console\Command;

class CongeAcquerir extends Command
{
    protected $signature = 'conge:acquerir';
    protected $description = 'Ajoute les jours de congé mensuels (2j) aux soldes des employés actifs';

    public function handle(CongeBalanceService $service): int
    {
        $this->info('Acquisition mensuelle des congés...');

        $count = $service->acquerirMensuel();

        $this->info("$count employé(s) mis à jour.");

        return Command::SUCCESS;
    }
}
