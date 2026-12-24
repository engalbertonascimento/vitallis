<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalPrescriptionItem extends Model
{
    protected $fillable = [
        'medical_prescription_id',
        'medication_name',
        'presentation',
        'dose',
        'route',
        'frequency',
        'duration',
        'instructions',
        'pharmacy_medication_id',
        'authorized_quantity',
        'authorized_unit',
    ];

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescription::class, 'medical_prescription_id');
    }
}