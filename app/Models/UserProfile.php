<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $table = 'user_profiles';

    protected $fillable = [
        'user_id',
        'social_name',
        'cpf',
        'rg',
        'birth_date',
        'sex',
        'phone',
        'mobile_phone',
        'postal_code',
        'street',
        'number',
        'complement',
        'district',
        'city',
        'state',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
