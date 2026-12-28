<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\PharmacyMedication as Med;
use App\Services\{PharmacyAccess,WorkContext,PharmacyOperations as Ops};
use App\Http\Middleware\{RequirePharmacyAccess,ResolveWorkContext};
use Database\Seeders\PharmacyPermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Route};
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class PharmacyOperationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url')) throw new \RuntimeException('SQLite :memory: obrigatório.');
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Banco de teste inválido.');
        // Schema mínimo real das consultas RBAC; sem acessar a base de demonstração.
        foreach ([
            'users'=>'id INTEGER PRIMARY KEY, name TEXT',
            'professional_registrations'=>'id INTEGER PRIMARY KEY, user_id INTEGER, council TEXT, registration_number TEXT, registration_state TEXT, issued_at TEXT, expires_at TEXT, active BOOLEAN, deleted_at TEXT',
            'roles'=>'id INTEGER PRIMARY KEY, slug TEXT UNIQUE, name TEXT, description TEXT, scope_type TEXT, network_id INTEGER, unit_id INTEGER, system BOOLEAN, active BOOLEAN, deleted_at TEXT, created_at TEXT, updated_at TEXT',
            'permissions'=>'id INTEGER PRIMARY KEY, slug TEXT UNIQUE, name TEXT, description TEXT, created_at TEXT, updated_at TEXT',
            'permission_role'=>'id INTEGER PRIMARY KEY, role_id INTEGER, permission_id INTEGER, created_at TEXT, updated_at TEXT, UNIQUE(role_id,permission_id)',
            'role_user'=>'id INTEGER PRIMARY KEY, user_id INTEGER, role_id INTEGER, unit_id INTEGER, network_id INTEGER, active BOOLEAN',
            'networks'=>'id INTEGER PRIMARY KEY, name TEXT, active BOOLEAN, deleted_at TEXT',
            'units'=>'id INTEGER PRIMARY KEY, name TEXT, network_id INTEGER, active BOOLEAN, deleted_at TEXT',
            'unit_settings'=>'unit_id INTEGER PRIMARY KEY, has_pharmacy BOOLEAN, has_medication_dispensing BOOLEAN',
            'service_locations'=>'id INTEGER PRIMARY KEY, name TEXT, unit_id INTEGER, active BOOLEAN, deleted_at TEXT',
            'service_location_user'=>'user_id INTEGER, service_location_id INTEGER, active BOOLEAN',
            'unit_permission_overrides'=>'id INTEGER PRIMARY KEY, unit_id INTEGER, role_id INTEGER, permission_id INTEGER, allowed BOOLEAN',
            'user_permission_overrides'=>'id INTEGER PRIMARY KEY, user_id INTEGER, unit_id INTEGER, permission_id INTEGER, allowed BOOLEAN',
            'user_contexts'=>'user_id INTEGER PRIMARY KEY, network_id INTEGER, unit_id INTEGER',
        ] as $table=>$columns) DB::statement("CREATE TABLE $table ($columns)");
        DB::table('permissions')->insert(['slug'=>'dashboard.view','name'=>'Painel']);
        DB::table('networks')->insert([['id'=>1,'name'=>'Rede A','active'=>1],['id'=>2,'name'=>'Rede B','active'=>1]]);
        DB::table('units')->insert([
            ['id'=>1,'network_id'=>1,'name'=>'Unidade A','active'=>1],
            ['id'=>2,'network_id'=>1,'name'=>'Unidade B','active'=>1],
            ['id'=>3,'network_id'=>2,'name'=>'Unidade C','active'=>1],
            ['id'=>4,'network_id'=>1,'name'=>'Sem configuração','active'=>1],
        ]);
        DB::table('unit_settings')->insert([
            ['unit_id'=>1,'has_pharmacy'=>1,'has_medication_dispensing'=>1],
            ['unit_id'=>2,'has_pharmacy'=>0,'has_medication_dispensing'=>1],
            ['unit_id'=>3,'has_pharmacy'=>1,'has_medication_dispensing'=>1],
        ]);
        (new PharmacyPermissionSeeder)->run();
        (require database_path('migrations/2026_12_24_190000_create_catalog_reference_tables.php'))->up();
        (new \Database\Seeders\PharmacyCatalogPermissionSeeder)->run();
        (require database_path('migrations/2026_12_24_200000_create_pharmacy_medication_tables.php'))->up();
        (require database_path('migrations/2026_12_26_180000_add_medication_revision_to_pharmacy_medications.php'))->up();
        DB::statement('CREATE TABLE patients (id INTEGER PRIMARY KEY, name TEXT)');
        DB::statement('CREATE TABLE medical_encounters (id INTEGER PRIMARY KEY)');
        foreach(['2026_12_21_163931_create_warehouse_items_table','2026_12_21_163932_create_warehouse_stocks_table','2026_12_21_163933_create_warehouse_movements_table','2026_12_18_184159_create_medical_prescriptions_table','2026_12_18_184200_create_medical_prescription_items_table','2026_12_24_220000_create_pharmacy_operations_tables'] as $migration)(require database_path('migrations/'.$migration.'.php'))->up();
    }
    private function actor(string $role, int $id=10, ?int $unit=null,int $network=1): User
    {
        $user=new User();$user->id=$id;$user->active=true;
        DB::table('users')->insert(['id'=>$id,'name'=>'QA']);
        if($role==='pharmacy-pharmacist')DB::table('professional_registrations')->insert(['user_id'=>$id,'council'=>'CRF','registration_number'=>'QA-'.$id,'registration_state'=>'BA','active'=>1]);
        DB::table('role_user')->insert(['user_id'=>$id,'role_id'=>$this->role($role),
            'unit_id'=>$unit,'network_id'=>$network,'active'=>true]);
        return $user;
    }
    private function role(string $slug): int
    {
        return (int)DB::table('roles')->where('slug',$slug)->value('id');
    }
    private function permission(string $slug): int
    {
        return (int)DB::table('permissions')->where('slug',$slug)->value('id');
    }
    private function select(User $user,string $role,int $unit=1): void
    {
        $row=collect(WorkContext::options($user->id))->first(fn($r)=>$r->slug===$role&&$r->unit_id===$unit);
        $this->assertNotNull($row);
        $request = request();
        $request->setLaravelSession(app('session.store'));
        WorkContext::activate($request, $row);
        $this->assertSame($unit ?: null, $request->session()->get('active_unit_id'));
    }
    private function forbidden(User $user,string $permission='pharmacy.view'): void
    {
        try {
            $request=request();
            $request->setUserResolver(fn()=>$user);
            (new RequirePharmacyAccess)->handle($request,fn()=>response('OK'),$permission);
            $this->fail('Acesso indevido.');
        } catch (HttpExceptionInterface $e) { $this->assertSame(403,$e->getStatusCode()); }
    }

    private function fails(int $status,callable $callback): void {
        try {$callback();$this->fail('Acesso indevido');}
        catch(HttpExceptionInterface $e){$this->assertSame($status,$e->getStatusCode());}
    }
    private function invalid(callable $f): void {
        try{$f();$this->fail('Validação esperada.');}catch(\Illuminate\Validation\ValidationException $e){$this->assertNotEmpty($e->errors());}
    }
    private function reference(int $network,string $kind,string $name,string $status='active'): int {
        return DB::table('catalog_reference_entries')->insertGetId(['network_id'=>$network,'kind'=>$kind,'name'=>$name,'name_key'=>strtolower($name),'status'=>$status,'version'=>1,'created_by'=>10,'updated_by'=>10,'created_at'=>now(),'updated_at'=>now()]);
    }
    private function callOp(User $user,string $role,string $action,array $data=[],int $unit=1):int {
        $this->select($user,$role,$unit);
        return Ops::execute($user,Ops::ACTIONS[$action][0],$action,$data+[
            'reason'=>'Homologação QA','context_key'=>Med::contextKey(WorkContext::current($user)),
            'request_key'=>(string)\Illuminate\Support\Str::uuid()
        ]);
    }
    private function medId():int {
        $measure=$this->reference(1,'unidades-de-medida','Unidade QA');
        return DB::table('pharmacy_medications')->insertGetId(['network_id'=>1,'name'=>'Produto QA','name_key'=>'produto qa','code'=>'QA-OP','code_key'=>'qa-op','measure_id'=>$measure,'status'=>'active','configuration'=>json_encode(['prescribable'=>true]),'validated_by'=>11,'created_by'=>11,'updated_by'=>11,'created_at'=>now(),'updated_at'=>now()]);
    }
    private function setupStock():array {
        $m=$this->actor('pharmacy-manager',10);$p=$this->actor('pharmacy-pharmacist',11);$a=$this->actor('pharmacy-assistant',12);
        $id=$this->medId();
        $this->callOp($m,'pharmacy-manager','link',['medication_id'=>$id]);
        $link=DB::table('pharmacy_warehouse_links')->first();
        $receipt=$this->callOp($a,'pharmacy-assistant','receipt',['link_id'=>$link->id,'quantity'=>'10','batch'=>'QA-A','expiry'=>today()->addYear()->toDateString()]);
        $this->fails(403,fn()=>$this->callOp($a,'pharmacy-assistant','receipt_approve',['operation_id'=>$receipt,'version'=>1]));
        $this->assertSame(0,DB::table('warehouse_stocks')->count());
        $this->callOp($p,'pharmacy-pharmacist','receipt_approve',['operation_id'=>$receipt,'version'=>1]);
        $lot=DB::table('pharmacy_lots')->first();
        $this->assertSame(10000,(int)$lot->milli);
        $this->assertSame(10.0,(float)DB::table('warehouse_stocks')->value('quantity'));
        return [$m,$p,$a,$id,$link,$lot];
    }
    public function test_receipt_purchase_inventory_and_replay():void {
        [$m,$p,$a,$id,$link,$lot]=$this->setupStock();
        $other=$this->actor('pharmacy-manager',13);
        $supplier=$this->reference(1,'fornecedores','Fornecedor QA');
        $replenish=$this->callOp($a,'pharmacy-assistant','replenish',['quantity'=>'5','link_id'=>$link->id]);
        $this->callOp($m,'pharmacy-manager','replenish_approve',['operation_id'=>$replenish,'version'=>1]);
        $purchase=$this->callOp($m,'pharmacy-manager','purchase',['quantity'=>'5','link_id'=>$link->id,'supplier_id'=>$supplier,'replenishment_id'=>$replenish]);
        $this->fails(403,fn()=>$this->callOp($m,'pharmacy-manager','purchase_approve',['operation_id'=>$purchase,'version'=>1]));
        $this->callOp($other,'pharmacy-manager','purchase_approve',['operation_id'=>$purchase,'version'=>1]);
        $receipt=$this->callOp($a,'pharmacy-assistant','receipt',['quantity'=>'5','link_id'=>$link->id,'batch'=>'QA-B','expiry'=>today()->addYear()->toDateString(),'purchase_id'=>$purchase]);
        $this->callOp($p,'pharmacy-pharmacist','receipt_approve',['operation_id'=>$receipt,'version'=>1]);
        $this->assertSame(15.0,(float)DB::table('warehouse_stocks')->value('quantity'));
        $count=$this->callOp($a,'pharmacy-assistant','inventory',['quantity'=>'9','lot_id'=>$lot->id]);
        $this->callOp($a,'pharmacy-assistant','inventory_submit',['operation_id'=>$count,'version'=>1]);
        $key=(string)\Illuminate\Support\Str::uuid();
        $data=['quantity'=>'1','lot_id'=>$lot->id,'request_key'=>$key];
        $first=$this->callOp($a,'pharmacy-assistant','issue',$data);
        $this->assertSame($first,$this->callOp($a,'pharmacy-assistant','issue',$data));
        $this->assertSame(14.0,(float)DB::table('warehouse_stocks')->value('quantity'));
        $this->fails(409,fn()=>$this->callOp($m,'pharmacy-manager','inventory_approve',['operation_id'=>$count,'version'=>2]));
        $this->assertSame(14.0,(float)DB::table('warehouse_stocks')->value('quantity'));
        $this->assertSame(1,DB::table('pharmacy_operation_events')->where('request_key',$key)->count());
    }
    public function test_explicit_prescription_dispensing_return_and_isolation():void {
        [$m,$p,$a,$id,$link,$lot]=$this->setupStock();
        $this->invalid(fn()=>Ops::normalizePrescription(['pharmacy_medication_id'=>$id],1,1));
        $item=Ops::normalizePrescription(['pharmacy_medication_id'=>$id,'authorized_quantity'=>'3','dose'=>'QA','route'=>'QA','frequency'=>'QA'],1,1);
        DB::table('patients')->insert(['id'=>1,'name'=>'Paciente QA']);
        DB::table('medical_encounters')->insert(['id'=>1]);
        $rx=DB::table('medical_prescriptions')->insertGetId(['medical_encounter_id'=>1,'patient_id'=>1,'network_id'=>1,'unit_id'=>1,'professional_user_id'=>11,'status'=>'registered','prescribed_at'=>now()]);
        $rxItem=DB::table('medical_prescription_items')->insertGetId($item+['medical_prescription_id'=>$rx]);
        $this->fails(403,fn()=>$this->callOp($a,'pharmacy-assistant','dispense_direct',['rx_id'=>$rxItem,'lot_id'=>$lot->id,'quantity'=>'2','checked'=>'1']));
        $delivery=$this->callOp($p,'pharmacy-pharmacist','dispense_direct',['rx_id'=>$rxItem,'lot_id'=>$lot->id,'quantity'=>'2','checked'=>'1']);
        $this->fails(422,fn()=>$this->callOp($p,'pharmacy-pharmacist','dispense_direct',['rx_id'=>$rxItem,'lot_id'=>$lot->id,'quantity'=>'2','checked'=>'1']));
        $d=DB::table('pharmacy_dispensation_items')->where('operation_id',$delivery)->first();
        $this->callOp($p,'pharmacy-pharmacist','return',['dispensation_id'=>$d->id,'quantity'=>'1','checked'=>'1']);
        $this->assertSame(8.0,(float)DB::table('warehouse_stocks')->value('quantity'));
        $this->assertSame(1000,(int)DB::table('pharmacy_dispensation_items')->value('returned_milli'));
        $foreign=$this->actor('pharmacy-pharmacist',14,3,2);
        $this->fails(404,fn()=>$this->callOp($foreign,'pharmacy-pharmacist','dispense_direct',['rx_id'=>$rxItem,'lot_id'=>$lot->id,'quantity'=>'1','checked'=>'1'],3));
        DB::table('unit_settings')->where('unit_id',1)->update(['has_medication_dispensing'=>0]);
        $this->select($p,'pharmacy-pharmacist');
        $this->fails(403,fn()=>Ops::context($p,'dispensacao'));
    }
    public function test_kits_and_unit_transfer():void {
        [$m,$p,$a,$id,$link,$lot]=$this->setupStock();
        $kit=$this->callOp($a,'pharmacy-assistant','kit',['name'=>'Kit QA','components'=>[['link_id'=>$link->id,'quantity'=>'2']]]);
        $this->callOp($p,'pharmacy-pharmacist','kit_approve',['operation_id'=>$kit,'version'=>1]);
        $this->callOp($a,'pharmacy-assistant','kit_issue',['operation_id'=>$kit,'version'=>2,'quantity'=>'2']);
        $this->assertSame(6.0,(float)DB::table('warehouse_stocks')->value('quantity'));
        $this->fails(422,fn()=>$this->callOp($a,'pharmacy-assistant','kit_issue',['operation_id'=>$kit,'version'=>2,'quantity'=>'4']));
        $this->assertSame(6.0,(float)DB::table('warehouse_stocks')->value('quantity'));
        DB::table('unit_settings')->where('unit_id',2)->update(['has_pharmacy'=>1]);
        $tr=$this->callOp($a,'pharmacy-assistant','transfer',['lot_id'=>$lot->id,'quantity'=>'2','destination_unit_id'=>2]);
        $this->callOp($m,'pharmacy-manager','transfer_approve',['operation_id'=>$tr,'version'=>1]);
        $this->callOp($p,'pharmacy-pharmacist','transfer_receive',['operation_id'=>$tr,'version'=>2],2);
        $this->assertSame(4.0,(float)DB::table('warehouse_stocks')->where('unit_id',1)->value('quantity'));
        $this->assertSame(2.0,(float)DB::table('warehouse_stocks')->where('unit_id',2)->value('quantity'));
        $this->assertSame(6000,(int)DB::table('pharmacy_lots')->sum('milli'));
    }
    public function test_sqlite_write_mutex_blocks_second_writer():void {
        $tmp=tempnam(sys_get_temp_dir(),'pharmacy-qa-');
        try{
            $a=new \PDO('sqlite:'.$tmp);$b=new \PDO('sqlite:'.$tmp);
            $a->setAttribute(\PDO::ATTR_ERRMODE,\PDO::ERRMODE_EXCEPTION);$b->setAttribute(\PDO::ATTR_ERRMODE,\PDO::ERRMODE_EXCEPTION);
            $a->exec('CREATE TABLE mutex (id INTEGER PRIMARY KEY, revision INTEGER)');$a->exec('INSERT INTO mutex VALUES (1,0)');
            $b->exec('PRAGMA busy_timeout=1');$a->exec('BEGIN IMMEDIATE');$a->exec('UPDATE mutex SET revision=revision+1 WHERE id=1');
            try{$b->exec('UPDATE mutex SET revision=revision+1 WHERE id=1');$this->fail('Escrita concorrente não bloqueada.');}
            catch(\PDOException $e){$this->assertSame(5,(int)$e->errorInfo[1]);}
            $a->exec('COMMIT');$b->exec('UPDATE mutex SET revision=revision+1 WHERE id=1');
            $this->assertSame(2,(int)$b->query('SELECT revision FROM mutex')->fetchColumn());$a=$b=null;
        }finally{@unlink($tmp);}
    }
    public function test_routes_and_custom_permission_denial():void {
        $u=$this->actor('pharmacy-assistant',10);
        $this->select($u,'pharmacy-assistant');
        $this->assertArrayNotHasKey('compras',Ops::visible($u));
        $this->assertNotNull(Route::getRoutes()->getByName('pharmacy.operations.store'));
        DB::table('user_permission_overrides')->insert(['user_id'=>10,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.stock.view'),'allowed'=>0]);
        $this->assertFalse(Ops::allow($u,'stock.view'));
        DB::table('unit_settings')->where('unit_id',1)->update(['has_pharmacy'=>0]);
        $this->assertSame([],Ops::visible($u));
    }

    public function test_medication_approval_queue_network_scope_return_and_history():void {
        $p=$this->actor('pharmacy-pharmacist',10);
        $other=$this->actor('pharmacy-pharmacist',11,3,2);
        $assistant=$this->actor('pharmacy-assistant',12);
        (new \Database\Seeders\FunctionalPermissionSeeder)->run();
        $this->select($p,'pharmacy-pharmacist');
        $queue=\App\Services\PharmacyApprovalQueue::class;
        $this->assertTrue($queue::available($p));
        $id=Med::create($p,['name'=>'Produto QA fila','code'=>'QA-FILA']);
        Med::transition($p,$id,(int)Med::get($p,$id)->version,'submitted');
        $this->assertSame([$id],$queue::medications($p,'pending')->pluck('id')->all());
        $this->assertSame(0,$queue::medications($p,'returned')->total());
        $this->select($other,'pharmacy-pharmacist',3);
        $this->assertSame(0,$queue::medications($other,'pending')->total());
        $this->select($assistant,'pharmacy-assistant');
        $this->assertTrue($queue::available($assistant));
        $this->assertFalse(Med::canValidate($assistant));
        $this->assertSame(1,$queue::medications($assistant,'pending')->total());
        $this->select($p,'pharmacy-pharmacist');
        Med::transition($p,$id,(int)Med::get($p,$id)->version,'draft','Corrigir QA');
        $this->assertSame(0,$queue::medications($p,'pending')->total());
        $this->assertSame([$id],$queue::medications($p,'returned')->pluck('id')->all());
        $this->assertSame('Corrigir QA',Med::decode($queue::medications($p,'returned')->items()[0]->decision)['reason']);
        $this->assertSame(1,$queue::medications($p,'history')->total());
        Med::transition($p,$id,(int)Med::get($p,$id)->version,'submitted');
        $this->assertSame(0,$queue::medications($p,'returned')->total());
        $this->assertSame(1,$queue::medications($p,'pending','QA-FILA')->total());
        $this->assertSame(1,$queue::medications($p,'history')->total());
        $measure=$this->reference(1,'unidades-de-medida','Medida fila QA');
        $category=$this->reference(1,'categorias','Categoria fila QA');
        $class=$this->reference(1,'classes-terapeuticas','Classe fila QA');
        $form=$this->reference(1,'formas-farmaceuticas','Forma fila QA');
        $ingredient=$this->reference(1,'principios-ativos','Ingrediente fila QA');
        Med::save($p,$id,(int)Med::get($p,$id)->version,'identificacao',[
            'name'=>'Produto QA fila','code'=>'QA-FILA','presentation'=>'Apresentação QA','pack_quantity'=>1,
            'category_id'=>$category,'class_id'=>$class,'form_id'=>$form,'measure_id'=>$measure]);
        Med::save($p,$id,(int)Med::get($p,$id)->version,'composicao',['items'=>[['reference_id'=>$ingredient,'amount'=>1,'measure_id'=>$measure]]]);
        Med::save($p,$id,(int)Med::get($p,$id)->version,'configuracoes',array_fill_keys(array_keys(Med::FLAGS),0));
        Med::transition($p,$id,(int)Med::get($p,$id)->version,'active');
        $this->assertSame(10,(int)Med::get($p,$id)->validated_by);
        $this->assertSame(0,$queue::medications($p,'pending')->total());
        $this->assertSame(2,$queue::medications($p,'history')->total());
        foreach(Ops::PAGES['aprovacoes'][1] as $slug)
            DB::table('user_permission_overrides')->insert(['user_id'=>10,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.'.$slug),'allowed'=>0]);
        $this->assertArrayHasKey('aprovacoes',Ops::visible($p));
        $this->assertSame(1,(int)Ops::context($p,'aprovacoes')->unit_id);
        DB::table('professional_registrations')->where('user_id',10)->update(['active'=>false]);
        $this->assertTrue($queue::available($p));
        $this->assertFalse(Med::canValidate($p));
        $this->assertArrayHasKey('aprovacoes',Ops::visible($p));
        $this->assertSame(0,$queue::medications($p,'pending')->total());
        DB::table('unit_settings')->where('unit_id',1)->update(['has_pharmacy'=>0]);
        $this->fails(403,fn()=>$queue::medications($p,'pending'));
    }

    public function test_active_medication_keeps_published_prescription_data_and_rejects_linked_identity_change():void{
        (new \Database\Seeders\FunctionalPermissionSeeder)->run();
        $manager=$this->actor('pharmacy-manager',10);
        $p=$this->actor('pharmacy-pharmacist',11);
        $id=$this->medId();
        $this->callOp($manager,'pharmacy-manager','link',['medication_id'=>$id]);
        $this->select($p,'pharmacy-pharmacist');
        $this->assertNotNull(Ops::prescriptionOptions(1,1)->firstWhere('id',$id));
        $before=Med::get($p,$id);
        $this->invalid(fn()=>Med::save($p,$id,(int)$before->version,'identificacao',['name'=>$before->name,'code'=>$before->code,'measure_id'=>$before->measure_id,'presentation'=>'Embalagem diferente QA']));
        $this->assertSame((int)$before->version,(int)Med::get($p,$id)->version);
        $flags=array_fill_keys(array_keys(Med::FLAGS),0);
        $this->assertTrue(Med::save($p,$id,(int)$before->version,'configuracoes',$flags));
        $draft=Med::get($p,$id);
        $this->assertSame('active',$draft->status);
        $this->assertTrue(Med::decode($draft->configuration)['prescribable']);
        $this->assertFalse(Med::editorDetails($p,$draft)['configuracoes']['prescribable']);
        Med::transition($p,$id,(int)$draft->version,'submitted');
        $this->assertNotNull(Ops::prescriptionOptions(1,1)->firstWhere('id',$id));
        $this->assertSame('submitted',Med::get($p,$id)->revision_status);
        $this->invalid(fn()=>Med::transition($p,$id,(int)Med::get($p,$id)->version,'active'));
        $this->assertSame('submitted',Med::get($p,$id)->revision_status);
        $this->assertNotNull(Ops::prescriptionOptions(1,1)->firstWhere('id',$id));
    }
}
