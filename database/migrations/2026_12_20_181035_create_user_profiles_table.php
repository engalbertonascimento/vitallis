
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {

            $table->id();

            // Vinculo com o usuario
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            // Dados pessoais
            $table->string('social_name', 255)->nullable();
            $table->string('cpf', 11)->nullable()->unique();
            $table->string('rg', 30)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('sex', 30)->nullable();

            // Contato
            $table->string('phone', 20)->nullable();
            $table->string('mobile_phone', 20)->nullable();

            // Endereco
            $table->string('postal_code', 8)->nullable();
            $table->string('street', 255)->nullable();
            $table->string('number', 20)->nullable();
            $table->string('complement', 255)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 2)->nullable();

            // Controle de registro
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
