<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_exam_request_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('medical_exam_request_id')
                ->constrained('medical_exam_requests')
                ->cascadeOnDelete();

            $table->string('exam_category', 100);
            $table->string('exam_name');
            $table->text('instructions')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_exam_request_items');
    }
};
