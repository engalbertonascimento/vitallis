
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_specialties', function (Blueprint $table) {

            $table->id();

            // Registro profissional
            $table->foreignId('professional_registration_id')
                ->constrained('professional_registrations')
                ->cascadeOnDelete();

            // Especialidade existente no Vitallis
            $table->foreignId('specialty_id')
                ->constrained('specialties')
                ->restrictOnDelete();

            // Registro de qualificacao de especialista
            $table->string('rqe', 30)->nullable();

            // Informacoes complementares
            $table->boolean('is_primary')->default(false);
            $table->date('registered_at')->nullable();
            $table->text('notes')->nullable();

            // Controle
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Impede especialidades duplicadas no mesmo registro
            $table->unique(
                ['professional_registration_id', 'specialty_id'],
                'professional_specialty_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_specialties');
    }
};
