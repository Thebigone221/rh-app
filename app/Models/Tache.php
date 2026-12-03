<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tache extends Model
{
    protected $fillable = [
        'titre',
        'description',
        'statut',
        'priorite',
        'assignee_id',
        'date_echeance',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'date_echeance' => 'date',
        ];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Employe::class, 'assignee_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }
}
