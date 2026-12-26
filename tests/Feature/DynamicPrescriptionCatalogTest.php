<?php

namespace Tests\Feature;

use App\Services\DynamicPrescriptionCatalog as Catalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class DynamicPrescriptionCatalogTest extends TestCase
{
    protected function setUp():void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default')!=='sqlite'
            || config('database.connections.sqlite.database')!==':memory:' || config('database.connections.sqlite.url'))
            throw new \RuntimeException('SQLite :memory: obrigatório.');
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName()!==':memory:') throw new \RuntimeException('Banco de testes inválido.');
        foreach ([
            'unit_settings'=>'unit_id INTEGER PRIMARY KEY, has_pharmacy BOOLEAN, has_medication_dispensing BOOLEAN',
            'units'=>'id INTEGER PRIMARY KEY, network_id INTEGER, active BOOLEAN, deleted_at TEXT',
            'pharmacy_warehouse_links'=>'id INTEGER PRIMARY KEY',
            'pharmacy_medications'=>'id INTEGER PRIMARY KEY, network_id INTEGER, name TEXT, presentation TEXT, trade_name TEXT, code TEXT, measure_id INTEGER, configuration TEXT, prescribing TEXT, safety TEXT, status TEXT, validated_by INTEGER, revision_data TEXT',
            'catalog_reference_entries'=>'id INTEGER PRIMARY KEY, network_id INTEGER, kind TEXT, status TEXT, code TEXT, name TEXT',
            'pharmacy_medication_references'=>'id INTEGER PRIMARY KEY, medication_id INTEGER, slot TEXT, reference_id INTEGER, measure_id INTEGER, amount TEXT',
        ] as $table=>$schema) DB::statement("CREATE TABLE $table ($schema)");
        DB::table('units')->insert([['id'=>1,'network_id'=>1,'active'=>1],['id'=>2,'network_id'=>1,'active'=>1],['id'=>3,'network_id'=>2,'active'=>1]]);
        DB::table('unit_settings')->insert([
            ['unit_id'=>1,'has_pharmacy'=>1,'has_medication_dispensing'=>1],
            ['unit_id'=>2,'has_pharmacy'=>1,'has_medication_dispensing'=>0],
            ['unit_id'=>3,'has_pharmacy'=>1,'has_medication_dispensing'=>1],
        ]);
        foreach ([[1,1,'unidades-de-medida','active','QA'],[2,1,'vias-de-administracao','active','Via QA'],[3,1,'frequencias','active','Frequência QA'],[4,2,'vias-de-administracao','active','Outra rede'],[5,1,'vias-de-administracao','inactive','Via inativa']] as [$id,$network,$kind,$state,$name]){
            DB::table('catalog_reference_entries')->insert(['id'=>$id,'network_id'=>$network,'kind'=>$kind,'status'=>$state,'code'=>$name,'name'=>$name]);
        }
        $base=['network_id'=>1,'name'=>'[DEMO] QA','presentation'=>'Simulação','trade_name'=>null,'code'=>'QA','measure_id'=>1,
            'configuration'=>json_encode(['prescribable'=>true]),'prescribing'=>json_encode(['reference_posology'=>'Simulação','technical_reference'=>'QA','dose_measure_id'=>1,'dose_options'=>['1','2.5']]),
            'safety'=>'{}','status'=>'active','validated_by'=>1,'revision_data'=>json_encode(['name'=>'Proposta não publicada'])];
        DB::table('pharmacy_medications')->insert(['id'=>1]+$base);
        DB::table('pharmacy_medications')->insert(['id'=>2,'status'=>'submitted']+$base);
        DB::table('pharmacy_medications')->insert(['id'=>3,'network_id'=>2]+$base);
        DB::table('pharmacy_medications')->insert(['id'=>4]+$base);
        foreach([1,2,3] as $id) {
            foreach([[2,'route'],[3,'frequency'],[4,'route'],[5,'route']] as [$ref,$slot])
                DB::table('pharmacy_medication_references')->insert(['medication_id'=>$id,'slot'=>$slot,'reference_id'=>$ref]);
        }
    }
    public function test_catalog_uses_published_data_active_references_and_current_unit():void
    {
        $options=Catalog::options(1,1);
        $this->assertSame([1],array_keys($options));
        $this->assertSame('[DEMO] QA',$options[1]['name']);
        $this->assertSame(['Via QA'],$options[1]['routes']);
        $this->assertSame(['1 QA','2,5 QA'],$options[1]['dose_options']);
        $this->assertSame(['Frequência QA'],$options[1]['frequencies']);
        $this->assertSame([] , Catalog::options(1,2));
        $this->assertSame([] , Catalog::options(1,3));
        DB::table('pharmacy_medications')->where('id',1)->update(['revision_data'=>'{"name":"Nova proposta"}']);
        $this->assertSame($options[1]['fingerprint'],Catalog::options(1,1)[1]['fingerprint']);
        DB::table('pharmacy_medications')->where('id',1)->update(['presentation'=>'Outra apresentação publicada']);
        $this->assertNotSame($options[1]['fingerprint'],Catalog::options(1,1)[1]['fingerprint']);
    }
    public function test_server_rejects_unapproved_route_frequency_and_stale_data():void
    {
        $options=Catalog::options(1,1);
        $item=['pharmacy_medication_id'=>1,'catalog_fingerprint'=>$options[1]['fingerprint'],'route'=>'Via QA','frequency'=>'Frequência QA','dose'=>'1 QA'];
        $this->assertArrayNotHasKey('catalog_fingerprint',Catalog::check($item,$options,'items.0.'));
        foreach ([
            ['dose'=>'3 QA'],['dose'=>''],['route'=>'Outra rede'],['frequency'=>'Não cadastrada'],['catalog_fingerprint'=>str_repeat('a',64)],['pharmacy_medication_id'=>2],
        ] as $change) {
            try {Catalog::check($change+$item,$options,'items.0.');$this->fail('Deveria rejeitar a alteração');}
            catch (ValidationException $e) {$this->assertNotEmpty($e->errors());}
        }
        $external=['medication_name'=>'[DEMO] Externa','dose'=>'QA','route'=>'QA','frequency'=>'QA'];
        $this->assertSame($external,Catalog::check($external,[],'items.0.'));
    }
}
