<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AntenatalVisit extends Model
{
    protected $fillable = [
        'patient_id',
        'visit_date',
        'gestational_age_weeks',
        'weight_kg',
        'blood_pressure',
        'fundal_height_cm',
        'fetal_heartbeat',
        'next_visit_date',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'next_visit_date' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
