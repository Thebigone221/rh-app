<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnboardingTemplate extends Model
{
    protected $fillable = [
        'titre', 'description', 'etapes', 'departement', 'est_actif',
    ];

    protected function casts(): array
    {
        return [
            'etapes' => 'array',
            'est_actif' => 'boolean',
        ];
    }
}
