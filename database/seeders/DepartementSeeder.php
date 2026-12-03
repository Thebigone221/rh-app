<?php

namespace Database\Seeders;

use App\Models\Departement;
use Illuminate\Database\Seeder;

class DepartementSeeder extends Seeder
{
    public function run(): void
    {
        $departements = [
            ['nom' => 'Direction Générale', 'description' => 'Direction générale de l\'entreprise'],
            ['nom' => 'Ressources Humaines', 'description' => 'Gestion des ressources humaines'],
            ['nom' => 'Technologies de l\'Information', 'description' => 'Service informatique et digital'],
            ['nom' => 'Finance et Comptabilité', 'description' => 'Gestion financière et comptable'],
            ['nom' => 'Marketing et Communication', 'description' => 'Marketing et communication'],
            ['nom' => 'Commercial', 'description' => 'Force de vente et commerce'],
            ['nom' => 'Juridique', 'description' => 'Service juridique et contentieux'],
        ];

        foreach ($departements as $dep) {
            Departement::firstOrCreate(['nom' => $dep['nom']], $dep);
        }
    }
}
