<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patient_clinical_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('network_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('label', 255);
            $table->string('code', 20)->nullable();
            $table->string('category', 32)->nullable();
            $table->text('reaction')->nullable();
            $table->string('severity', 20)->nullable();
            $table->string('verification', 20)->nullable();
            $table->string('status', 20);
            $table->date('onset_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['patient_id','network_id','unit_id','kind','status'], 'pce_scope_kind_status');
        });

        Schema::create('patient_clinical_entry_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('patient_clinical_entries')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_role_id')->constrained('roles')->restrictOnDelete();
            $table->string('action', 20);
            $table->json('before_data')->nullable();
            $table->json('after_data');
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->index(['entry_id','id']);
        });

        Schema::create('patient_allergy_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('network_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('status', 24);
            $table->text('notes')->nullable();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_role_id')->constrained('roles')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->index(['patient_id','network_id','unit_id','id'], 'par_scope_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_allergy_reviews');
        Schema::dropIfExists('patient_clinical_entry_events');
        Schema::dropIfExists('patient_clinical_entries');
    }
};
