
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_password_reset_logs', function (Blueprint $table) {

            $table->id();

            // Usuario que teve a senha redefinida
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Responsavel pela redefinicao
            $table->foreignId('reset_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Contexto administrativo
            $table->foreignId('network_id')
                ->nullable()
                ->constrained('networks')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units')
                ->restrictOnDelete();

            // Motivo obrigatorio
            $table->text('reason');

            // Metodo de redefinicao
            $table->string('reset_method', 30);

            // Informacoes de rastreabilidade
            $table->ipAddress('ip_address')->nullable();

            $table->text('user_agent')->nullable();

            // Validade da senha temporaria
            $table->timestamp('temporary_password_expires_at')
                ->nullable();

            // Data da redefinicao
            $table->timestamp('created_at')->useCurrent();

            // Indices para consultas de auditoria
            $table->index(['user_id', 'created_at']);
            $table->index(['reset_by_user_id', 'created_at']);
            $table->index(['network_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_password_reset_logs');
    }
};
