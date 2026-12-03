<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareerPlan extends Model
{
    protected $fillable = [
        'employe_id',
        'poste_actuel',
        'poste_cible',
        'statut',
        'date_debut',
        'date_fin_prevue',
        'objectifs',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin_prevue' => 'date',
            'objectifs' => 'array',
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
}
