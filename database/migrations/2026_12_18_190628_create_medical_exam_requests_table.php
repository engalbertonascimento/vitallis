<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_exam_requests', function (Blueprint $table) {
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

            $table->string('priority', 20)->default('routine');
            $table->string('status', 30)->default('requested');
            $table->text('clinical_justification')->nullable();
            $table->timestamp('requested_at');

            $table->timestamps();

            $table->index([
                'patient_id',
                'unit_id',
                'requested_at',
            ], 'medical_exam_requests_patient_unit_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_exam_requests');
    }
};
