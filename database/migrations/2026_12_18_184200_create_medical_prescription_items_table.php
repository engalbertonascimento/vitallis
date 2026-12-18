<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_prescription_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('medical_prescription_id')
                ->constrained('medical_prescriptions')
                ->cascadeOnDelete();

            $table->string('medication_name');
            $table->string('presentation')->nullable();
            $table->string('dose');
            $table->string('route', 50);
            $table->string('frequency');
            $table->string('duration')->nullable();
            $table->text('instructions')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_prescription_items');
    }
};
