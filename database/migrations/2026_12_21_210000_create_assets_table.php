<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('network_id')->constrained('networks');
            $table->foreignId('unit_id')->constrained('units');

            $table->string('asset_number', 100);
            $table->string('number_origin', 20)->default('existing');

            $table->string('name');
            $table->string('category', 100)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('model', 150)->nullable();
            $table->string('serial_number', 150)->nullable();

            $table->string('location', 150)->nullable();
            $table->string('condition', 50)->default('good');
            $table->string('status', 50)->default('active');

            $table->date('acquired_at')->nullable();
            $table->decimal('acquisition_value', 12, 2)->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['network_id', 'asset_number']);
            $table->index(['network_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
