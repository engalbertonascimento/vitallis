<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_inventory_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('warehouse_inventory_id')
                ->constrained('warehouse_inventories')
                ->cascadeOnDelete();

            $table->foreignId('warehouse_item_id')
                ->constrained('warehouse_items')
                ->restrictOnDelete();

            $table->decimal('system_quantity', 12, 3);
            $table->decimal('counted_quantity', 12, 3)->nullable();
            $table->decimal('difference', 12, 3)->nullable();

            $table->text('reason')->nullable();

            $table->timestamps();

            $table->unique(
                ['warehouse_inventory_id', 'warehouse_item_id'],
                'warehouse_inventory_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_inventory_items');
    }
};
