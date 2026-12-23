<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPasswordResetLog extends Model
{
    protected $table = 'user_password_reset_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'reset_by_user_id',
        'network_id',
        'unit_id',
        'reason',
        'reset_method',
        'ip_address',
        'user_agent',
        'temporary_password_expires_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'temporary_password_expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reset_by_user_id');
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(Network::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}