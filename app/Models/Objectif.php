<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Objectif extends Model
{
    use HasFactory;

    protected $fillable = [
        'employe_id', 'titre', 'description', 'categorie',
        'date_debut', 'date_fin', 'statut', 'progression', 'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'progression' => 'integer',
        ];
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function keyResults(): HasMany
    {
        return $this->hasMany(KeyResult::class);
    }

    public function recalculerProgression(): void
    {
        $krs = $this->keyResults;
        if ($krs->isEmpty()) {
            $this->update(['progression' => 0]);
            return;
        }

        $totalPoids = $krs->sum('poids');
        if ($totalPoids === 0) {
            $this->update(['progression' => 0]);
            return;
        }

        $progression = $krs->sum(function ($kr) use ($totalPoids) {
            $ratio = $kr->valeur_cible > 0
                ? min($kr->valeur_actuelle / $kr->valeur_cible, 1)
                : 0;
            return ($ratio * $kr->poids / $totalPoids) * 100;
        });

        $this->update(['progression' => round($progression)]);

        if ($this->progression >= 100) {
            $this->update(['statut' => 'atteint']);
        }
    }
}
