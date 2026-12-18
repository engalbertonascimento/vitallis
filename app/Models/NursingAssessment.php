<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingAssessment extends Model
{
    protected $fillable = [
        'patient_id',
        'network_id',
        'unit_id',
        'appointment_id',
        'professional_user_id',
        'chief_complaint',
        'symptom_duration',
        'medical_history',
        'allergies',
        'current_medications',
        'lifestyle',
        'blood_pressure',
        'heart_rate',
        'respiratory_rate',
        'temperature',
        'oxygen_saturation',
        'weight',
        'height',
        'blood_glucose',
        'pain_scale',
        'nursing_notes',
        'referral',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
        ];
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

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
