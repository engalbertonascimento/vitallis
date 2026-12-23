<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'network_id',
        'unit_id',
        'asset_number',
        'number_origin',
        'name',
        'category',
        'brand',
        'model',
        'serial_number',
        'location',
        'condition',
        'status',
        'acquired_at',
        'acquisition_value',
        'notes',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'acquisition_value' => 'decimal:2',
        ];
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(Network::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
