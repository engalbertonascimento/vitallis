<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('warehouse_item_id')
                ->constrained('warehouse_items')
                ->restrictOnDelete();

            $table->decimal('quantity', 12, 3)->default(0);

            $table->timestamps();

            $table->unique(
                ['unit_id', 'warehouse_item_id'],
                'warehouse_stock_unit_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_stocks');
    }
};
