<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Skill extends Model
{
    protected $fillable = ['nom', 'categorie', 'description'];

    public function employes(): BelongsToMany
    {
        return $this->belongsToMany(Employe::class)->withPivot('niveau', 'certifie')->withTimestamps();
    }
}
