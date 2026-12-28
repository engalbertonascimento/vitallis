<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('medical_prescription_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->unique()->constrained('medical_prescriptions')->restrictOnDelete();
            $table->foreignId('source_prescription_id')->constrained('medical_prescriptions')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_role_id')->constrained('roles')->restrictOnDelete();
            $table->timestamp('reviewed_at');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('medical_prescription_copies')->exists())
            throw new \RuntimeException('Não remova a auditoria de prescrições com registros.');
        Schema::dropIfExists('medical_prescription_copies');
    }
};
