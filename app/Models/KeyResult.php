<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeyResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'objectif_id', 'titre', 'valeur_cible',
        'valeur_actuelle', 'unite', 'poids',
    ];

    protected function casts(): array
    {
        return [
            'valeur_cible' => 'decimal:2',
            'valeur_actuelle' => 'decimal:2',
        ];
    }

    public function objectif(): BelongsTo
    {
        return $this->belongsTo(Objectif::class);
    }
}
