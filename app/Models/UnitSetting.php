<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitSetting extends Model
{
    protected $fillable = [
        'unit_id',
        'requires_reception_checkin',
        'requires_nursing_triage',
        'requires_nursing_before_medical',
        'requires_clinical_record_before_completion',
        'allow_direct_medical_start',
        'operates_24h',
        'operates_on_holidays',
        'accepts_walk_ins',
        'accepts_appointments',
        'has_pharmacy',
        'has_warehouse',
        'has_laboratory',
        'has_vaccination_room',
        'has_procedure_room',
        'has_dressing_room',
        'has_observation_room',
        'has_beds',
        'has_consulting_rooms',
        'has_reception',
        'has_nursing_room',
        'has_inventory_control',
        'has_medication_dispensing',
        'has_material_control',
        'has_equipment_management',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'requires_reception_checkin' => 'boolean',
            'requires_nursing_triage' => 'boolean',
            'requires_nursing_before_medical' => 'boolean',
            'requires_clinical_record_before_completion' => 'boolean',
            'allow_direct_medical_start' => 'boolean',
            'operates_24h' => 'boolean',
            'operates_on_holidays' => 'boolean',
            'accepts_walk_ins' => 'boolean',
            'accepts_appointments' => 'boolean',
            'has_pharmacy' => 'boolean',
            'has_warehouse' => 'boolean',
            'has_laboratory' => 'boolean',
            'has_vaccination_room' => 'boolean',
            'has_procedure_room' => 'boolean',
            'has_dressing_room' => 'boolean',
            'has_observation_room' => 'boolean',
            'has_beds' => 'boolean',
            'has_consulting_rooms' => 'boolean',
            'has_reception' => 'boolean',
            'has_nursing_room' => 'boolean',
            'has_inventory_control' => 'boolean',
            'has_medication_dispensing' => 'boolean',
            'has_material_control' => 'boolean',
            'has_equipment_management' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
