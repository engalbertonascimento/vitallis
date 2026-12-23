<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinical_evolution_snapshots', function (Blueprint $table) {
            $table->foreignId('clinical_evolution_id')->constrained('clinical_evolutions')->restrictOnDelete();
            $table->primary('clinical_evolution_id');
            $table->longText('payload');
            $table->timestamp('created_at');
        });
    }
    public function down(): void
    {
        throw new \RuntimeException('Rollback destrutivo bloqueado: preserve os campos originais das evoluções concluídas.');
    }
};
