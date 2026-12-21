<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseMovement extends Model
{
    protected $fillable = [
        'unit_id',
        'warehouse_item_id',
        'user_id',
        'movement_type',
        'quantity',
        'batch_number',
        'expiration_date',
        'reason',
        'destination_service_location_id',
        'received_by_user_id',
        'destination_service_location_id',
        'received_by_user_id',
        'destination_type',
        'destination_name',
        'received_by',
        'purpose',

    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'expiration_date' => 'date',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WarehouseItem::class, 'warehouse_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destinationLocation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ServiceLocation::class, 'destination_service_location_id');
    }

    public function receivedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

}
