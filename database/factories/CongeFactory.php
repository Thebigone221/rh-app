<?php

namespace Database\Factories;

use App\Models\Employe;
use Illuminate\Database\Eloquent\Factories\Factory;

class CongeFactory extends Factory
{
    public function definition(): array
    {
        $duree = $this->faker->numberBetween(1, 15);
        $dateDebut = new \DateTime($this->faker->date());
        $dateFin = (clone $dateDebut)->modify('+' . $duree . ' days')->format('Y-m-d');
        $dateDebut = $dateDebut->format('Y-m-d');

        return [
            'employe_id' => Employe::factory(),
            'type' => $this->faker->randomElement(['annuel', 'maladie', 'maternite', 'exceptionnel']),
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'duree' => $duree,
            'motif' => $this->faker->sentence,
            'statut' => 'en_attente',
        ];
    }
}
