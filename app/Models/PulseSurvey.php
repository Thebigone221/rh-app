<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PulseSurvey extends Model
{
    protected $fillable = ['titre', 'questions', 'created_by', 'actif'];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'actif' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PulseResponse::class);
    }
}
