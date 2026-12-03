<?php

namespace Database\Seeders;

use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\CongeBalance;
use App\Models\Employe;
use App\Models\Evaluation;
use App\Models\PredictionIA;
use Illuminate\Database\Seeder;

class DataTestSeeder extends Seeder
{
    public function run(): void
    {
        $employes = Employe::all();
        if ($employes->isEmpty()) {
            $this->command->info('Aucun employé trouvé. Skip.');
            return;
        }

        $types = ['annuel', 'maladie', 'exceptionnel', 'maternite'];
        $statuts = ['en_attente', 'approuve', 'approuve', 'refuse'];

        // --- Congés ---
        for ($i = 0; $i < 15; $i++) {
            $employe = $employes->random();
            $start = now()->subDays(rand(1, 60));
            Conge::firstOrCreate([
                'employe_id' => $employe->id,
                'date_debut' => $start->format('Y-m-d'),
            ], [
                'type' => $types[array_rand($types)],
                'date_fin' => (clone $start)->addDays(rand(1, 10))->format('Y-m-d'),
                'duree' => rand(1, 10),
                'motif' => 'Congé test',
                'statut' => $statuts[array_rand($statuts)],
                'created_at' => now()->subDays(rand(1, 30)),
            ]);
        }

        // --- Évaluations ---
        for ($i = 0; $i < 30; $i++) {
            $employe = $employes->random();
            $date = now()->subDays(rand(1, 90))->format('Y-m-d');
            Evaluation::firstOrCreate([
                'employe_id' => $employe->id,
                'date' => $date,
            ], [
                'score' => rand(50, 100),
                'evaluateur_id' => $employe->user_id,
                'commentaires' => 'Évaluation test',
            ]);
        }

        // --- Bulletins de paie ---
        foreach ($employes as $e) {
            for ($m = 1; $m <= 3; $m++) {
                $date = now()->subMonths($m - 1);
                $base = $e->salaire_base ?? rand(250000, 2500000);
                BulletinPaie::firstOrCreate(
                    ['employe_id' => $e->id, 'mois' => $date->month, 'annee' => $date->year],
                    [
                        'salaire_base' => $base,
                        'primes' => [['libelle' => 'Prime ancienneté', 'montant' => rand(10000, 100000)]],
                        'deductions' => [['libelle' => 'IRPP', 'montant' => rand(20000, 150000)]],
                        'net_a_payer' => $base + rand(10000, 100000) - rand(20000, 150000),
                        'statut' => 'genere',
                        'date_generation' => $date,
                    ]
                );
            }
        }

        // --- Prédictions IA ---
        for ($i = 0; $i < 10; $i++) {
            $employe = $employes->random();
            PredictionIA::firstOrCreate([
                'employe_id' => $employe->id,
                'type_prediction' => 'turnover',
            ], [
                'valeur' => rand(10, 85) / 100,
                'date_prediction' => now()->subDays(rand(1, 30)),
                'niveau_confidence' => rand(60, 95) / 100,
                'facteurs_risque' => ['Ancienneté', 'Salaire'],
                'recommandations' => ['Suivi mensuel recommandé'],
            ]);
        }

        $this->command->info('Données de test ajoutées : congés, évaluations, bulletins, prédictions.');
    }
}
