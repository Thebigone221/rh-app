<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Candidat extends Model
{
    protected $fillable = [
        'offre_id', 'nom', 'prenom', 'email', 'telephone',
        'cv_path', 'lettre_path', 'statut', 'score_matching', 'analyse_ia',
    ];

    protected function casts(): array
    {
        return [
            'analyse_ia' => 'array',
        ];
    }

    public function offre(): BelongsTo
    {
        return $this->belongsTo(OffreRecrutement::class, 'offre_id');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }
}
