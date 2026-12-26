<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class PrescriptionCopyPermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('permissions')->insertOrIgnore([
            'slug' => 'prescriptions.copy',
            'name' => 'Copiar prescrições anteriores',
            'description' => 'Requer acesso ao prontuário, consulta e criação de prescrições, atendimento ativo e revisão explícita.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
