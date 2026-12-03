<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Formation extends Model
{
    use HasFactory;

    protected $fillable = [
        'titre', 'description', 'formateur', 'type',
        'date_debut', 'date_fin', 'duree_heures',
        'statut', 'cout', 'lieu',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'cout' => 'decimal:2',
        ];
    }

    public function employes(): BelongsToMany
    {
        return $this->belongsToMany(Employe::class, 'formation_employe')
            ->withPivot('statut', 'note', 'date_inscription')
            ->withTimestamps();
    }
}
