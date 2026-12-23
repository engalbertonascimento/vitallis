<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalSpecialty extends Model
{
    use SoftDeletes;

    protected $table = 'professional_specialties';

    protected $fillable = [
        'professional_registration_id',
        'specialty_id',
        'rqe',
        'is_primary',
        'registered_at',
        'notes',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'registered_at' => 'date',
            'active' => 'boolean',
        ];
    }

    public function professionalRegistration(): BelongsTo
    {
        return $this->belongsTo(ProfessionalRegistration::class);
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }
}