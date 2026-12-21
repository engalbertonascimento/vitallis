<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('warehouse_item_id')
                ->constrained('warehouse_items')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('movement_type', 30);
            $table->decimal('quantity', 12, 3);

            $table->string('batch_number', 100)->nullable();
            $table->date('expiration_date')->nullable();
            $table->text('reason')->nullable();

            $table->timestamps();

            $table->index([
                'unit_id',
                'warehouse_item_id',
                'created_at',
            ], 'warehouse_movements_unit_item_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_movements');
    }
};
