
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Troca obrigatoria de senha
            $table->boolean('must_change_password')
                ->default(false);

            // Ultima alteracao de senha
            $table->timestamp('password_changed_at')
                ->nullable();

            // Ultima redefinicao administrativa
            $table->timestamp('password_reset_at')
                ->nullable();

            // Validade da senha temporaria
            $table->timestamp('temporary_password_expires_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropColumn([
                'must_change_password',
                'password_changed_at',
                'password_reset_at',
                'temporary_password_expires_at',
            ]);
        });
    }
};
