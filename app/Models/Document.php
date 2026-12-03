<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    protected $fillable = ['nom', 'extension', 'categorie', 'employe_id', 'fichier_path', 'taille'];

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }
}
