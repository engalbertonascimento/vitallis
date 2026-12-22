<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_settings', function (Blueprint $table) {
            $table->boolean('operates_24h')->default(false);
            $table->boolean('operates_on_holidays')->default(false);
            $table->boolean('accepts_walk_ins')->default(false);
            $table->boolean('accepts_appointments')->default(true);

            $table->boolean('has_pharmacy')->default(false);
            $table->boolean('has_warehouse')->default(false);
            $table->boolean('has_laboratory')->default(false);
            $table->boolean('has_vaccination_room')->default(false);
            $table->boolean('has_procedure_room')->default(false);
            $table->boolean('has_dressing_room')->default(false);
            $table->boolean('has_observation_room')->default(false);
            $table->boolean('has_beds')->default(false);
            $table->boolean('has_consulting_rooms')->default(false);
            $table->boolean('has_reception')->default(true);
            $table->boolean('has_nursing_room')->default(false);

            $table->boolean('has_inventory_control')->default(false);
            $table->boolean('has_medication_dispensing')->default(false);
            $table->boolean('has_material_control')->default(false);
            $table->boolean('has_equipment_management')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('unit_settings', function (Blueprint $table) {
            $table->dropColumn([
                'operates_24h',
                'operates_on_holidays',
                'accepts_walk_ins',
                'accepts_appointments',
                'has_pharmacy',
                'has_warehouse',
                'has_laboratory',
                'has_vaccination_room',
                'has_procedure_room',
                'has_dressing_room',
                'has_observation_room',
                'has_beds',
                'has_consulting_rooms',
                'has_reception',
                'has_nursing_room',
                'has_inventory_control',
                'has_medication_dispensing',
                'has_material_control',
                'has_equipment_management',
            ]);
        });
    }
};
