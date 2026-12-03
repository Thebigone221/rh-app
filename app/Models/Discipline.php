<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Discipline extends Model
{
    protected $fillable = [
        'employe_id',
        'type',
        'motif',
        'sanction',
        'date',
        'statut',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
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
