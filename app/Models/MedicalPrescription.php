<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalPrescription extends Model
{
    protected $fillable = [
        'medical_encounter_id',
        'patient_id',
        'network_id',
        'unit_id',
        'professional_user_id',
        'status',
        'general_instructions',
        'prescribed_at',
    ];

    protected function casts(): array
    {
        return [
            'prescribed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MedicalPrescriptionItem::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professional_user_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function medicalEncounter(): BelongsTo
    {
        return $this->belongsTo(MedicalEncounter::class);
    }
}
