<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseInventoryItem extends Model
{
    protected $fillable = [
        'warehouse_inventory_id',
        'warehouse_item_id',
        'system_quantity',
        'counted_quantity',
        'difference',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'system_quantity' => 'decimal:3',
            'counted_quantity' => 'decimal:3',
            'difference' => 'decimal:3',
        ];
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(
            WarehouseInventory::class,
            'warehouse_inventory_id'
        );
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(
            WarehouseItem::class,
            'warehouse_item_id'
        );
    }
}
