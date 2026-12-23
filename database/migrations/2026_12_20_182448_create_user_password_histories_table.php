
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_password_histories', function (Blueprint $table) {

            $table->id();

            // Usuario associado
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Hash da senha anterior
            $table->string('password_hash', 255);

            // Data de armazenamento
            $table->timestamp('created_at')->useCurrent();

            // Otimizacao das consultas ao historico
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_password_histories');
    }
};
