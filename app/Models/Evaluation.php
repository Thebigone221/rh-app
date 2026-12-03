<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    protected $fillable = [
        'employe_id', 'date', 'objectifs', 'commentaires',
        'score', 'evaluateur_id', 'statut',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'objectifs' => 'array',
            'score' => 'float',
        ];
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }

    public function evaluateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluateur_id');
    }
}
