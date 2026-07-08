<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class OffreRecrutementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titre' => $this->faker->jobTitle,
            'description' => $this->faker->paragraph,
            'type_contrat' => $this->faker->randomElement(['CDI', 'CDD', 'Stage', 'Freelance']),
            'experience_requise' => $this->faker->randomElement(['1-2 ans', '3-5 ans', '5-10 ans', '10+ ans']),
            'competences_requises' => $this->faker->randomElements(['PHP', 'Laravel', 'Vue.js', 'React', 'Python', 'Docker', 'Kubernetes', 'MySQL', 'MongoDB', 'AWS'], 3),
            'salaire_propose' => $this->faker->numberBetween(300000, 2000000),
            'statut' => 'ouvert',
        ];
    }
}
