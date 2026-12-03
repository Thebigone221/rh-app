<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CongeBalance extends Model
{
    protected $fillable = [
        'employe_id', 'jours_acquis_annuel', 'jours_pris_annuel',
        'jours_reportes', 'jours_exceptionnels_pris', 'enfant_a_charge',
        'dernier_acquis', 'annee_courante',
    ];

    protected function casts(): array
    {
        return [
            'dernier_acquis' => 'date',
        ];
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }

    public function getSoldeAnnuelAttribute(): float
    {
        return round($this->jours_acquis_annuel + $this->jours_reportes - $this->jours_pris_annuel, 1);
    }

    public function getSoldeExceptionnelAttribute(): float
    {
        return round(10 - $this->jours_exceptionnels_pris, 1);
    }
}
