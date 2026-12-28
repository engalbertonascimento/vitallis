<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientDocumentPermissionSeeder extends Seeder
{
    public static function definitions(): array
    {
        $result = [];
        foreach (['administrative' => 'cadastrais', 'clinical' => 'clínicos'] as $group => $label) {
            foreach (['view' => 'Visualizar', 'create' => 'Anexar'] as $action => $verb) {
                $result["patient_documents.$group.$action"] = "$verb documentos digitalizados $label";
            }
        }
        return $result;
    }
    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::definitions() as $slug => $name) {
                if (DB::table('permissions')->where('slug', $slug)->exists()) continue;
                DB::table('permissions')->insert([
                    'slug' => $slug, 'name' => $name,
                    'description' => 'Infraestrutura de documentos digitalizados do paciente.',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }
}
