<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalEvolution extends Model
{
    protected $fillable = [
        'medical_encounter_id',
        'patient_id',
        'network_id',
        'unit_id',
        'professional_user_id',
        'evolution_type',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    public function medicalEncounter(): BelongsTo
    {
        return $this->belongsTo(MedicalEncounter::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'professional_user_id'
        );
    }
}
