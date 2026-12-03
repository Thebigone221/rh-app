<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandeSignature extends Model
{
    protected $fillable = [
        'demandeur_id', 'signataire_id', 'titre',
        'description', 'fichier', 'statut',
        'commentaire', 'date_signature',
    ];

    protected function casts(): array
    {
        return [
            'date_signature' => 'datetime',
        ];
    }

    public function demandeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'demandeur_id');
    }

    public function signataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signataire_id');
    }
}
