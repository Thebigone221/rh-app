<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offboarding extends Model
{
    protected $fillable = [
        'employe_id', 'type', 'statut', 'etapes', 'progression',
        'date_depart', 'date_fin', 'motif', 'notes', 'documents_rendus', 'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'etapes' => 'array',
            'progression' => 'array',
            'documents_rendus' => 'array',
            'date_depart' => 'date',
            'date_fin' => 'date',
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
