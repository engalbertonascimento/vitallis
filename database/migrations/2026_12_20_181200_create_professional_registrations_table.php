
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_registrations', function (Blueprint $table) {

            $table->id();

            // Profissional
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Registro profissional
            $table->string('council', 30);
            $table->string('registration_number', 50);
            $table->string('registration_state', 2);
            $table->string('professional_category', 100)->nullable();

            // Informacoes complementares
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->text('notes')->nullable();

            // Controle
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Impede registros profissionais duplicados
            $table->unique(
                ['council', 'registration_number', 'registration_state'],
                'professional_registration_unique'
            );

            $table->index(['user_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_registrations');
    }
};
