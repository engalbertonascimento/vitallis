<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_evolutions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('medical_encounter_id')
                ->constrained('medical_encounters')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('network_id')
                ->constrained('networks')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('professional_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('evolution_type', 30);

            $table->longText('subjective')->nullable();
            $table->longText('objective')->nullable();
            $table->longText('assessment')->nullable();
            $table->longText('plan')->nullable();

            $table->timestamp('recorded_at');

            $table->timestamps();

            $table->index([
                'patient_id',
                'unit_id',
                'recorded_at',
            ], 'clinical_evolutions_patient_unit_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_evolutions');
    }
};
