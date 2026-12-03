<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulletinPaie extends Model
{
    /** @use HasFactory<\Database\Factories\BulletinPaieFactory> */
    use HasFactory;
    protected $table = 'bulletins_de_paie';
    protected $fillable = [
        'employe_id', 'mois', 'annee', 'salaire_base',
        'primes', 'deductions', 'net_a_payer', 'statut',
        'pdf_path', 'date_generation',
    ];

    protected function casts(): array
    {
        return [
            'primes' => 'array',
            'deductions' => 'array',
            'date_generation' => 'date',
        ];
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }
}
