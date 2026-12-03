<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 'feedbacks';
    protected $fillable = ['emetteur_id', 'destinataire_id', 'message', 'note', 'type'];

    public function emetteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emetteur_id');
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(Employe::class, 'destinataire_id');
    }
}
