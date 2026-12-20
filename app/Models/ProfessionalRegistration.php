<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfessionalRegistration extends Model
{
    use SoftDeletes;

    protected $table = 'professional_registrations';

    protected $fillable = [
        'user_id',
        'council',
        'registration_number',
        'registration_state',
        'professional_category',
        'issued_at',
        'expires_at',
        'notes',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialties(): HasMany
    {
        return $this->hasMany(ProfessionalSpecialty::class);
    }
}