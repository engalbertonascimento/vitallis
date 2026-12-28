<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinical_evolution_drafts', function (Blueprint $table) {
            $table->uuid('token')->primary();
            $table->foreignId('medical_encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('professional_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('active_slot')->nullable();
            $table->unsignedInteger('revision');
            $table->longText('payload')->nullable();
            $table->foreignId('finalized_id')->nullable()->constrained('clinical_evolutions')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['medical_encounter_id', 'professional_user_id', 'active_slot'], 'ce_drafts_active_unique');
        });

        Schema::create('clinical_evolution_addenda', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_token')->unique();
            $table->foreignId('clinical_evolution_id')->constrained()->restrictOnDelete();
            $table->foreignId('professional_user_id')->constrained('users')->restrictOnDelete();
            $table->longText('body');
            $table->timestamp('created_at');
            $table->index(['clinical_evolution_id', 'created_at']);
        });
    }

    public function down(): void
    {
        // A remoção dessas tabelas descartaria registros clínicos.
        throw new \RuntimeException('Rollback destrutivo bloqueado: preserve rascunhos e adendos.');
    }
};
