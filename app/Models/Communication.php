<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Communication extends Model
{
    protected $fillable = [
        'titre',
        'message',
        'type',
        'destinataires',
        'statut',
        'priorite',
        'cree_par',
        'date_envoi',
    ];

    protected function casts(): array
    {
        return [
            'destinataires' => 'array',
            'date_envoi' => 'datetime',
        ];
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }
}
