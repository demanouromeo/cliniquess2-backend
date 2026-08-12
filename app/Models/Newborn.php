<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Newborn extends Model
{
    protected $fillable = [
        'delivery_id',
        'first_name',
        'sex',
        'birth_weight_grams',
        'apgar_score_1min',
        'apgar_score_5min',
        'status',
        'notes',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
