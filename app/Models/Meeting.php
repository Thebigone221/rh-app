<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Meeting extends Model
{
    use HasFactory;

    protected $fillable = [
        'titre', 'description', 'date', 'heure',
        'lieu', 'user_id', 'statut',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'heure' => 'datetime:H:i',
        ];
    }

    public function organisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
