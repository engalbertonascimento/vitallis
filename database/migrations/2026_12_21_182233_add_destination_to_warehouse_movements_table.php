<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_movements', function (Blueprint $table) {
            $table->string('destination_type', 30)->nullable();
            $table->string('destination_name', 255)->nullable();
            $table->string('received_by', 255)->nullable();
            $table->string('purpose', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_movements', function (Blueprint $table) {
            $table->dropColumn([
                'destination_type',
                'destination_name',
                'received_by',
                'purpose',
            ]);
        });
    }
};
