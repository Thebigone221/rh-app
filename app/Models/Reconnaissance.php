<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reconnaissance extends Model
{
    protected $fillable = ['emetteur_id', 'destinataire_id', 'message', 'badge'];

    public function emetteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emetteur_id');
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(Employe::class, 'destinataire_id');
    }
}
