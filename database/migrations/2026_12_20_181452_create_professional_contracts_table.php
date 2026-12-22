
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_contracts', function (Blueprint $table) {

            $table->id();

            // Profissional
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Contexto contratual
            $table->foreignId('network_id')
                ->constrained('networks')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units')
                ->restrictOnDelete();

            // Dados contratuais
            $table->string('contract_type', 30);
            $table->string('employee_number', 50)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->string('cbo', 6)->nullable();

            // Pessoa juridica
            $table->string('cnpj', 14)->nullable();
            $table->string('legal_name', 255)->nullable();

            // Periodo contratual
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();

            // Informacoes complementares
            $table->text('notes')->nullable();

            // Controle
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Indices para consultas
            $table->index(['user_id', 'active']);
            $table->index(['network_id', 'unit_id']);
            $table->index(['network_id', 'employee_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_contracts');
    }
};
