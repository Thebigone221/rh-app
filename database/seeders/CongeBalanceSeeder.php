<?php

namespace Database\Seeders;

use App\Models\Employe;
use App\Services\CongeBalanceService;
use Illuminate\Database\Seeder;

class CongeBalanceSeeder extends Seeder
{
    public function run(CongeBalanceService $service): void
    {
        $employes = Employe::where('statut', '!=', 'termine')->get();

        foreach ($employes as $employe) {
            $service->initialiser($employe);
            $this->command?->info("Balance initialisée pour {$employe->full_name}");
        }

        $count = $employes->count();
        $this->command?->info("$count balance(s) initialisée(s).");
    }
}
