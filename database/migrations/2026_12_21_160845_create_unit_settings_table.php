<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->unique()
                ->constrained('units')
                ->restrictOnDelete();

            $table->boolean('requires_reception_checkin')->default(true);
            $table->boolean('requires_nursing_triage')->default(false);
            $table->boolean('requires_nursing_before_medical')->default(false);
            $table->boolean('requires_clinical_record_before_completion')->default(false);
            $table->boolean('allow_direct_medical_start')->default(false);

            $table->foreignId('updated_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_settings');
    }
};
