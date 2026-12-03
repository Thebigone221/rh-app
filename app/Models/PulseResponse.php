<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PulseResponse extends Model
{
    public $timestamps = false;

    protected $fillable = ['pulse_survey_id', 'employe_id', 'reponses', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'reponses' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(PulseSurvey::class, 'pulse_survey_id');
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }
}
