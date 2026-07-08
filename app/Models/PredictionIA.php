<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PredictionIA extends Model
{
    protected $table = 'predictions_ia';

    protected $fillable = [
        'employe_id', 'type_prediction', 'date_prediction', 'valeur',
        'niveau_confidence', 'facteurs_risque', 'recommandations', 'date_validation',
    ];

    protected function casts(): array
    {
        return [
            'date_prediction' => 'date',
            'date_validation' => 'date',
            'facteurs_risque' => 'array',
            'recommandations' => 'array',
        ];
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }
}
