<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nursing_assessments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('network_id')
                ->constrained('networks')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('appointment_id')
                ->nullable()
                ->constrained('appointments')
                ->nullOnDelete();

            $table->foreignId('professional_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('chief_complaint')->nullable();
            $table->string('symptom_duration')->nullable();

            $table->longText('medical_history')->nullable();
            $table->longText('allergies')->nullable();
            $table->longText('current_medications')->nullable();
            $table->longText('lifestyle')->nullable();

            $table->string('blood_pressure', 20)->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedTinyInteger('oxygen_saturation')->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->decimal('height', 5, 2)->nullable();
            $table->unsignedSmallInteger('blood_glucose')->nullable();
            $table->unsignedTinyInteger('pain_scale')->nullable();

            $table->longText('nursing_notes')->nullable();
            $table->text('referral')->nullable();

            $table->timestamps();

            $table->index(['patient_id', 'unit_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursing_assessments');
    }
};
