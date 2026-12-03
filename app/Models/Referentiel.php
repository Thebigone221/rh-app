<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referentiel extends Model
{
    protected $fillable = ['type', 'code', 'libelle'];

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
