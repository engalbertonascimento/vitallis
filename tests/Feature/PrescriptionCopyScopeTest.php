<?php
namespace Tests\Feature;

use App\Services\PrescriptionCopy;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PrescriptionCopyScopeTest extends TestCase
{
    public function test_source_is_scoped_to_patient_network_unit_and_registered_status(): void
    {
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url'))
            throw new \RuntimeException('SQLite :memory: obrigatório.');
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Banco inválido.');
        DB::statement('CREATE TABLE medical_prescriptions (id INTEGER PRIMARY KEY, patient_id INTEGER, network_id INTEGER, unit_id INTEGER, status TEXT)');
        foreach ([[1,1,1,1,'registered'],[2,2,1,1,'registered'],[3,1,2,1,'registered'],[4,1,1,2,'registered'],[5,1,1,1,'cancelled']] as [$id,$patient,$network,$unit,$status]){
            DB::table('medical_prescriptions')->insert(['id'=>$id,'patient_id'=>$patient,'network_id'=>$network,'unit_id'=>$unit,'status'=>$status]);
        }
        $this->assertTrue(PrescriptionCopy::source(1,1,1,1)->exists());
        foreach([2,3,4,5,999] as $id) $this->assertFalse(PrescriptionCopy::source($id,1,1,1)->exists());
    }
}
