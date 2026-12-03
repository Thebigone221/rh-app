<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Signature extends Model
{
    protected $fillable = ['user_id', 'image_data'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
