<?php

namespace Database\Factories;

use App\Models\Departement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'matricule' => 'EMP' . $this->faker->unique()->numerify('####'),
            'nom' => $this->faker->lastName,
            'prenom' => $this->faker->firstName,
            'email' => $this->faker->unique()->safeEmail,
            'telephone' => $this->faker->phoneNumber,
            'poste' => $this->faker->jobTitle,
            'date_embauche' => $this->faker->date(),
            'statut' => 'actif',
            'type_contrat' => $this->faker->randomElement(['CDI', 'CDD', 'Stage']),
            'salaire_base' => $this->faker->numberBetween(200000, 1500000),
            'departement_id' => Departement::factory(),
            'user_id' => User::factory(),
        ];
    }
}
