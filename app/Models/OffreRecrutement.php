<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OffreRecrutement extends Model
{
    /** @use HasFactory<\Database\Factories\OffreRecrutementFactory> */
    use HasFactory;
    protected $table = 'offres_recrutement';

    protected $fillable = [
        'titre', 'description', 'departement_id', 'type_contrat',
        'experience_requise', 'competences_requises', 'salaire_propose',
        'date_publication', 'date_limite', 'statut',
    ];

    protected function casts(): array
    {
        return [
            'competences_requises' => 'array',
            'date_publication' => 'date',
            'date_limite' => 'date',
        ];
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    public function candidats(): HasMany
    {
        return $this->hasMany(Candidat::class, 'offre_id');
    }
}
