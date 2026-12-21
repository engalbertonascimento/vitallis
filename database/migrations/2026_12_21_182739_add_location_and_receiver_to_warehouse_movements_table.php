<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_movements', function (Blueprint $table) {
            $table->foreignId('destination_service_location_id')
                ->nullable()
                ->constrained('service_locations')
                ->restrictOnDelete();

            $table->foreignId('received_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('received_by_user_id');
            $table->dropConstrainedForeignId('destination_service_location_id');
        });
    }
};
