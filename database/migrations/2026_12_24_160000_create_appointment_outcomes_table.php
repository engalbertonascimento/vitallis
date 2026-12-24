<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointment_outcomes', function(Blueprint $t){
            $t->id();
            $t->foreignId('appointment_id')->unique()->constrained('appointments')->restrictOnDelete();
            $t->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $t->foreignId('network_id')->constrained('networks')->restrictOnDelete();
            $t->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $t->enum('status',['draft','final']);
            $t->enum('disposition',['discharged','follow_up','referred','other'])->nullable();
            $t->text('conduct')->nullable();
            $t->text('instructions')->nullable();
            $t->text('notes')->nullable();
            $t->enum('follow_up',['none','as_needed','interval'])->nullable();
            $t->unsignedSmallInteger('interval_value')->nullable();
            $t->enum('interval_unit',['days','weeks','months'])->nullable();
            $t->unsignedInteger('revision')->default(1);
            $t->timestamp('finalized_at')->nullable();
            $t->timestamps();
            $t->index(['network_id','unit_id','patient_id','status'],'outcome_scope_idx');
        });
    }
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('appointment_outcomes')->exists())
            throw new RuntimeException('Existem desfechos gravados. Reversão cancelada.');
        Schema::dropIfExists('appointment_outcomes');
    }
};
