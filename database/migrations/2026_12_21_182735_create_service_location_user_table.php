<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_location_user', function (Blueprint $table) {
            $table->id();

            $table->foreignId('service_location_id')
                ->constrained('service_locations')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->boolean('active')->default(true);

            $table->timestamps();

            $table->unique(
                ['service_location_id', 'user_id'],
                'service_location_user_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_location_user');
    }
};
