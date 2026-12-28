<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\PharmacyMedication as Med;
use App\Services\{PharmacyAccess,WorkContext};
use App\Http\Middleware\{RequirePharmacyAccess,ResolveWorkContext};
use Database\Seeders\PharmacyPermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Route};
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class PharmacyMedicationTest extends TestCase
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
        (new \Database\Seeders\FunctionalPermissionSeeder)->run();
        (require database_path('migrations/2026_12_24_190000_create_catalog_reference_tables.php'))->up();
        (new \Database\Seeders\PharmacyCatalogPermissionSeeder)->run();
        (require database_path('migrations/2026_12_24_200000_create_pharmacy_medication_tables.php'))->up();
        (require database_path('migrations/2026_12_26_180000_add_medication_revision_to_pharmacy_medications.php'))->up();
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
    public function test_medication_workflow_and_isolation(): void {
        $a=$this->actor('pharmacy-assistant',10);$p=$this->actor('pharmacy-pharmacist',11);
        $this->select($a,'pharmacy-assistant');
        $id=Med::create($a,['name'=>'Medicamento QA','code'=>'QA-1','network_id'=>2,'status'=>'active']);
        $this->assertSame('draft',Med::get($a,$id)->status);$this->assertSame(1,(int)Med::get($a,$id)->network_id);
        $this->invalid(fn()=>Med::create($a,['name'=>'Duplicado','code'=>'qa-1']));
        $foreign=$this->reference(2,'principios-ativos','Externo');
        $ingredient=$this->reference(1,'principios-ativos','Ingrediente QA');
        $second=$this->reference(1,'principios-ativos','Segundo QA');
        $measure=$this->reference(1,'unidades-de-medida','Medida QA');
        $pending=$this->reference(1,'fabricantes','Pendente QA','pending');
        $this->invalid(fn()=>Med::save($a,$id,1,'composicao',['items'=>[['reference_id'=>$foreign,'amount'=>1,'measure_id'=>$measure]]]));
        $this->invalid(fn()=>Med::save($a,$id,1,'fabricantes',['items'=>[['reference_id'=>$pending]]]));
        $this->fails(403,fn()=>Med::save($a,$id,1,'configuracoes',[]));
        $this->fails(403,fn()=>Med::save($a,$id,1,'seguranca',[]));
        Med::save($a,$id,1,'composicao',['items'=>[['reference_id'=>$ingredient,'amount'=>1,'measure_id'=>$measure],['reference_id'=>$second,'amount'=>2,'measure_id'=>$measure]]]);
        $this->assertCount(2,Med::details($a,Med::get($a,$id))['composicao']['items']);
        $this->assertSame(2,(int)Med::get($a,$id)->version);
        $this->assertFalse(Med::save($a,$id,2,'composicao',['items'=>[['reference_id'=>$second,'amount'=>'2.000000','measure_id'=>$measure],['reference_id'=>$ingredient,'amount'=>'1.000','measure_id'=>$measure]]]));
        $this->assertSame(2,(int)Med::get($a,$id)->version);
        $this->fails(409,fn()=>Med::save($a,$id,1,'identificacao',['name'=>'QA','code'=>'QA-1']));
        Med::transition($a,$id,2,'submitted');
        $this->fails(403,fn()=>Med::transition($a,$id,3,'active'));
        $this->select($p,'pharmacy-pharmacist');
        $this->invalid(fn()=>Med::transition($p,$id,3,'active'));
        $category=$this->reference(1,'categorias','Categoria QA');
        $class=$this->reference(1,'classes-terapeuticas','Classe QA');
        $form=$this->reference(1,'formas-farmaceuticas','Forma QA');
        Med::save($p,$id,3,'identificacao',['name'=>'Medicamento QA','code'=>'QA-1','presentation'=>'Apresentacao QA','pack_quantity'=>1,'category_id'=>$category,'class_id'=>$class,'form_id'=>$form,'measure_id'=>$measure]);
        $flags=array_fill_keys(array_keys(Med::FLAGS),0);
        $this->invalid(fn()=>Med::save($p,$id,4,'configuracoes',array_replace($flags,['controlled'=>1])));
        Med::save($p,$id,4,'configuracoes',$flags);
        Med::transition($p,$id,5,'active');
        $this->assertSame('active',Med::get($p,$id)->status);
        $this->assertSame(6,DB::table('pharmacy_medication_events')->where('medication_id',$id)->count());
        $this->fails(422,fn()=>Med::transition($p,$id,6,'draft','Revisão QA'));
        $this->assertNotNull(Med::get($p,$id)->validated_by);
        Med::save($p,$id,6,'fiscal',['notes'=>'Nota administrativa']);
        $this->assertSame('active',Med::get($p,$id)->status);
        $this->assertNull(Med::get($p,$id)->revision_status);
        $this->assertSame('Nota administrativa',Med::details($p,Med::get($p,$id))['fiscal']['notes']);
        Med::save($p,$id,7,'configuracoes',array_replace($flags,['lot_control'=>1]));
        $live=Med::get($p,$id);
        $this->assertSame('active',$live->status);
        $this->assertSame('draft',$live->revision_status);
        $this->assertFalse(Med::save($p,$id,8,'configuracoes',array_replace($flags,['lot_control'=>1])));
        $this->assertSame(8,(int)Med::get($p,$id)->version);
        $this->assertFalse(Med::decode($live->configuration)['lot_control']);
        $this->assertTrue(Med::editorDetails($p,$live)['configuracoes']['lot_control']);
        $this->assertSame(11,(int)$live->validated_by);
        Med::transition($p,$id,8,'submitted');
        $this->assertSame([$id],\App\Services\PharmacyApprovalQueue::medications($p,'pending')->pluck('id')->all());
        $this->assertSame('active',Med::get($p,$id)->status);
        Med::transition($p,$id,9,'draft','Corrigir QA');
        $this->assertSame([$id],\App\Services\PharmacyApprovalQueue::medications($p,'returned')->pluck('id')->all());
        Med::transition($p,$id,10,'submitted');
        DB::table('professional_registrations')->where('user_id',11)->update(['active'=>0]);
        $this->fails(403,fn()=>Med::transition($p,$id,11,'active'));
        $this->assertSame('submitted',Med::get($p,$id)->revision_status);
        DB::table('professional_registrations')->where('user_id',11)->update(['active'=>1]);
        Med::transition($p,$id,11,'active');
        $this->assertNull(Med::get($p,$id)->revision_status);
        $this->assertTrue(Med::decode(Med::get($p,$id)->configuration)['lot_control']);
        $this->assertSame('active',Med::get($p,$id)->status);
        $other=$this->actor('pharmacy-pharmacist',12,3,2);$this->select($other,'pharmacy-pharmacist',3);
        $this->assertSame(0,Med::listing($other)->total());
        $this->fails(404,fn()=>Med::get($other,$id));
        $this->fails(404,fn()=>Med::save($other,$id,7,'identificacao',['name'=>'QA','code'=>'QA-1']));
        $this->fails(404,fn()=>Med::history($other,$id));
        $this->assertCount(0,Med::options($other)['fabricantes']??[]);
        DB::table('unit_settings')->where('unit_id',3)->update(['has_pharmacy'=>0]);
        $this->fails(403,fn()=>Med::listing($other));
    }
    public function test_stock_proposal_unit_and_permissions(): void {
        $p=$this->actor('pharmacy-pharmacist',10);$m=$this->actor('pharmacy-manager',11);$a=$this->actor('pharmacy-assistant',12);
        $this->select($p,'pharmacy-pharmacist');$id=Med::create($p,['name'=>'QA','code'=>'SKU']);
        $v=['minimum'=>2,'maximum'=>8,'reorder'=>4,'lead_days'=>1,'conservation'=>'documented','notes'=>'Referencia QA'];
        $this->fails(403,fn()=>Med::stock($p,$id,0,'approve',$v));
        $this->invalid(fn()=>Med::stock($p,$id,0,'propose',array_replace($v,['reorder'=>9])));
        Med::stock($p,$id,0,'propose',$v);
        $this->assertFalse(Med::stock($p,$id,1,'propose',$v));
        $stock=DB::table('pharmacy_medication_unit_parameters')->first();
        $this->assertNull($stock->approved);
        $this->assertNotNull($stock->proposal);
        $this->select($m,'pharmacy-manager');$this->fails(403,fn()=>Med::create($m,['name'=>'QA','code'=>'M']));
        Med::stock($m,$id,1,'accept',[]);
        $stock=DB::table('pharmacy_medication_unit_parameters')->first();
        $this->assertNull($stock->proposal);$this->assertNotNull($stock->approved);
        $this->fails(409,fn()=>Med::stock($m,$id,1,'approve',$v));
        DB::table('unit_settings')->where('unit_id',2)->update(['has_pharmacy'=>1]);$this->select($m,'pharmacy-manager',2);
        $this->assertSame([],Med::details($m,Med::get($m,$id))['estoque']);
        Med::stock($m,$id,0,'approve',$v);
        $this->assertSame(2,DB::table('pharmacy_medication_unit_parameters')->count());
        $this->assertSame(2,Med::history($m,$id)->total());
        $this->select($a,'pharmacy-assistant');$this->fails(403,fn()=>Med::stock($a,$id,2,'approve',$v));
    }
    public function test_routes_and_access_override(): void {
        $p=$this->actor('pharmacy-pharmacist',10);$this->select($p,'pharmacy-pharmacist');
        $this->assertCount(10,Med::TABS);
        foreach(['index','create','show','store','update','transition','stock'] as $name){
            $r=Route::getRoutes()->getByName('pharmacy.medications.'.$name);$this->assertNotNull($r);
            $this->assertContains(RequirePharmacyAccess::class.':pharmacy.view',$r->gatherMiddleware());
            $this->assertContains(RequirePharmacyAccess::class.':pharmacy.medications.view',$r->gatherMiddleware());
        }
        for($i=0;$i<10;$i++)Med::create($p,['name'=>'Teste '.$i,'code'=>'QA-'.$i]);
        $this->assertSame(10,Med::listing($p)->total());$this->assertCount(8,Med::listing($p)->items());
        DB::table('user_permission_overrides')->insert(['user_id'=>$p->id,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.medications.view'),'allowed'=>0]);
        $this->fails(403,fn()=>Med::listing($p));
    }
    public function test_joint_save_rolls_back_every_section_and_audit_on_error(): void {
        $u=$this->actor('pharmacy-pharmacist',10);$this->select($u,'pharmacy-pharmacist');
        $key=Med::contextKey(WorkContext::current($u));
        $ingredient=$this->reference(1,'principios-ativos','QA ingrediente');
        $measure=$this->reference(1,'unidades-de-medida','QA medida');
        $foreign=$this->reference(2,'principios-ativos','QA exterior');
        $sections=['identificacao'=>['name'=>'QA conjunto','code'=>'JOINT'],
            'composicao'=>['items'=>[['reference_id'=>$ingredient,'amount'=>1,'measure_id'=>$measure]]],
            'fiscal'=>['ncm'=>'invalido']];
        $changed=['composicao'=>1,'fiscal'=>1];
        try{Med::saveTogether($u,null,0,0,$key,'save',$sections,$changed);$this->fail('Deveria rejeitar fiscal');}
        catch(\Illuminate\Validation\ValidationException $e){$this->assertArrayHasKey('sections.fiscal.ncm',$e->errors());}
        $this->assertDatabaseCount('pharmacy_medications',0);
        $this->assertDatabaseCount('pharmacy_medication_references',0);
        $this->assertDatabaseCount('pharmacy_medication_events',0);
        $sections['fiscal']=['notes'=>'QA'];
        $id=Med::saveTogether($u,null,0,0,$key,'save',$sections,$changed);
        $r=Med::get($u,$id);$this->assertSame('draft',$r->status);
        $this->assertCount(1,Med::details($u,$r)['composicao']['items']);
        $this->assertSame('QA',Med::decode($r->fiscal)['notes']);
        $this->assertDatabaseCount('pharmacy_medication_events',3);
        $this->fails(409,fn()=>Med::saveTogether($u,$id,1,0,$key,'save',[],[]));
        $this->fails(409,fn()=>Med::saveTogether($u,$id,(int)$r->version,0,'0/0/0/0','save',[],[]));
        $sections['composicao']['items'][0]['reference_id']=$foreign;
        $this->invalid(fn()=>Med::saveTogether($u,$id,(int)$r->version,0,$key,'save',$sections,$changed));
        $this->assertSame((int)$r->version,(int)Med::get($u,$id)->version);
        $this->assertDatabaseCount('pharmacy_medication_events',3);
    }
    public function test_joint_actions_require_effective_permissions_and_valid_crf(): void {
        $a=$this->actor('pharmacy-assistant',10);$p=$this->actor('pharmacy-pharmacist',11);
        $this->select($a,'pharmacy-assistant');$key=Med::contextKey(WorkContext::current($a));
        $sections=['identificacao'=>['name'=>'QA','code'=>'QA-J']];
        $this->assertFalse(Med::canValidate($a));
        $this->fails(403,fn()=>Med::saveTogether($a,null,0,0,$key,'validate',$sections,[]));
        $this->fails(403,fn()=>Med::saveTogether($a,null,0,0,$key,'save',$sections+['seguranca'=>['review_status'=>'pending']],['seguranca'=>1]));
        $id=Med::saveTogether($a,null,0,0,$key,'submit',$sections,[]);
        $this->assertSame('submitted',Med::get($a,$id)->status);
        $this->select($p,'pharmacy-pharmacist');$key=Med::contextKey(WorkContext::current($p));
        $r=Med::get($p,$id);
        DB::table('professional_registrations')->where('user_id',11)->update(['expires_at'=>today()->subDay()]);
        $this->assertFalse(Med::canValidate($p));
        $this->fails(403,fn()=>Med::transition($p,$id,(int)$r->version,'active'));
        $this->fails(403,fn()=>Med::saveTogether($p,$id,(int)$r->version,0,$key,'validate',[],[]));
        DB::table('professional_registrations')->where('user_id',11)->update(['expires_at'=>null]);
        $this->assertTrue(Med::canValidate($p));
        $this->invalid(fn()=>Med::saveTogether($p,$id,(int)$r->version,0,$key,'validate',[],[]));
        $this->assertSame('submitted',Med::get($p,$id)->status);
        DB::table('user_permission_overrides')->insert(['user_id'=>11,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.safety.configure'),'allowed'=>0]);
        $this->assertFalse(Med::canValidate($p));
        $this->fails(403,fn()=>Med::saveTogether($p,$id,(int)$r->version,0,$key,'validate',[],[]));
    }
    public function test_joint_activation_and_stock_are_atomic_and_scoped(): void {
        $p=$this->actor('pharmacy-pharmacist',10);$this->select($p,'pharmacy-pharmacist');
        $key=Med::contextKey(WorkContext::current($p));
        $identity=['name'=>'QA','code'=>'QA-VALID','presentation'=>'QA','pack_quantity'=>1];
        foreach(Med::ID_REFS as $field=>$kind)$identity[$field]=$this->reference(1,$kind,'QA '.$kind);
        $ingredient=$this->reference(1,'principios-ativos','QA composição');
        $sections=['identificacao'=>$identity,'configuracoes'=>array_fill_keys(array_keys(Med::FLAGS),0),
            'composicao'=>['items'=>[['reference_id'=>$ingredient,'amount'=>1,'measure_id'=>$identity['measure_id']]]],
            'estoque'=>['minimum'=>1,'maximum'=>8,'reorder'=>4,'lead_days'=>1,'conservation'=>'documented','notes'=>'QA']];
        $changed=array_fill_keys(['configuracoes','composicao','estoque'],1);
        $bad=$sections;$bad['estoque']['reorder']=20;
        $this->invalid(fn()=>Med::saveTogether($p,null,0,0,$key,'validate',$bad,$changed));
        $this->assertDatabaseCount('pharmacy_medications',0);
        $this->assertDatabaseCount('pharmacy_medication_unit_parameters',0);
        $id=Med::saveTogether($p,null,0,0,$key,'validate',$sections,$changed);
        $r=Med::get($p,$id);$this->assertSame('active',$r->status);$this->assertSame(10,(int)$r->validated_by);
        $this->assertNotNull(DB::table('pharmacy_medication_unit_parameters')->value('proposal'));
        $this->assertNull(DB::table('pharmacy_medication_unit_parameters')->value('approved'));
        $this->invalid(fn()=>Med::saveTogether($p,$id,(int)$r->version,1,$key,'save',['identificacao'=>$identity],['identificacao'=>1]));
        $other=$this->actor('pharmacy-pharmacist',12,3,2);$this->select($other,'pharmacy-pharmacist',3);
        $this->fails(404,fn()=>Med::saveTogether($other,$id,(int)$r->version,0,Med::contextKey(WorkContext::current($other)),'save',[],[]));
        $this->assertSame(4,Med::listing($other,'','',4)->perPage());
    }

    public function test_pharmacy_interface_menu_and_catalog_operations_respect_effective_permissions(): void
    {
        $catalog=\App\Services\PharmacyCatalog::class;
        $nav=\App\Services\PharmacyNavigation::class;
        $this->assertCount(9,$catalog::KINDS);
        $this->assertCount(10,Med::TABS);
        $expected=[
            'pharmacy-assistant'=>['fabricantes'],
            'pharmacy-pharmacist'=>array_values(array_diff(array_keys($catalog::KINDS),['fabricantes','fornecedores'])),
            'pharmacy-manager'=>['fornecedores'],
        ];
        foreach($expected as $role=>$editable){
            $user=$this->actor($role,20+array_search($role,array_keys($expected),true));
            $this->select($user,$role);
            auth()->setUser($user);
            $this->assertSame($catalog::KINDS,$nav::navigation($user)['catalog']);
            $menu=view('pharmacy.sidebar')->render();
            $this->assertSame(1,substr_count($menu,'data-vt-config-link'));
            $this->assertStringContainsString('Cadastros auxiliares',$menu);
            $first=array_key_first($catalog::KINDS);
            foreach($catalog::KINDS as $kind=>$label){
                $href='href="'.route('pharmacy.catalog.index',$kind).'"';
                $this->assertSame($kind===$first?1:0,substr_count($menu,$href));
                $tabs=view('pharmacy.catalog._config-tabs',compact('kind'))->render();
                $this->assertSame(1,substr_count($tabs,'aria-current="page"'));
                $this->assertMatchesRegularExpression('~'.preg_quote($href,'~').'\s+aria-current="page"~',$tabs);
                foreach($catalog::KINDS as $key=>$text){
                    $this->assertSame(1,substr_count($tabs,'href="'.route('pharmacy.catalog.index',$key).'"'));
                    $this->assertStringContainsString('>'.e($text).'</a>',$tabs);
                }
                $this->assertSame(in_array($kind,$editable,true),$catalog::canEdit($user,$kind),$role.' '.$kind);
                if(!in_array($kind,$editable,true))$this->fails(403,fn()=>$catalog::create($user,$kind,['name'=>'QA']));
            }
            $this->assertSame($role!=='pharmacy-manager',Med::canCreate($user));
            $this->assertSame($role==='pharmacy-pharmacist',Med::canValidate($user));
            DB::table('user_permission_overrides')->insert(['user_id'=>$user->id,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.catalog.view'),'allowed'=>0]);
            $this->assertArrayNotHasKey('catalog',$nav::navigation($user));
            $this->assertStringNotContainsString(route('pharmacy.catalog.index','principios-ativos'),view('pharmacy.sidebar')->render());
            $this->fails(403,fn()=>$catalog::listing($user,'principios-ativos'));
            $this->assertFalse(Med::canCreate($user));
        }
        $this->assertDatabaseCount('catalog_reference_entries',0);
        $this->assertDatabaseCount('catalog_reference_events',0);
        foreach(['index','create','store','edit','update','status','history'] as $name){
            $route=Route::getRoutes()->getByName('pharmacy.catalog.'.$name);
            $this->assertNotNull($route);
            $this->assertContains(RequirePharmacyAccess::class.':pharmacy.view',$route->gatherMiddleware());
            $this->assertContains(RequirePharmacyAccess::class.':pharmacy.catalog.view',$route->gatherMiddleware());
        }
    }

    public function test_pharmacy_interactions_reuse_standard_modal_and_preserve_composition(): void
    {
        $path=resource_path('views/pharmacy');
        $files=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path,\FilesystemIterator::SKIP_DOTS));
        foreach($files as $file){
            if(!$file->isFile()||!str_ends_with($file->getFilename(),'.blade.php'))continue;
            $source=file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression('~(?<![\w$])(?:(?:window|globalThis)\s*\.\s*)?(?:alert|confirm|prompt)\s*\(~i',$source,$file->getFilename());
            $this->assertNotEmpty(app('blade.compiler')->compileString($source));
        }
        foreach(['medications/form','catalog/form','catalog/index'] as $name){
            $source=file_get_contents("$path/$name.blade.php");
            $this->assertStringContainsString("@include('pharmacy.interaction')",$source);
            $this->assertStringNotContainsString("@include('partials.vitallis-confirmacao')",$source);
        }
        $source=file_get_contents("$path/interaction.blade.php");
        $this->assertSame(1,substr_count($source,"@include('partials.vitallis-confirmacao')"));
        $this->assertStringContainsString('Sair sem salvar?',$source);
        $this->assertStringContainsString('role="status"',$source);
        $this->assertStringContainsString('Princípio ativo',file_get_contents("$path/medications/row.blade.php"));
        $this->assertArrayHasKey('composicao',Med::TABS);
    }
    public function test_tab_permissions_restrict_reads_writes_and_joint_payload(): void
    {
        $p=$this->actor('pharmacy-pharmacist',10);$this->select($p,'pharmacy-pharmacist');
        $id=Med::create($p,['name'=>'QA','code'=>'TAB-QA']);
        $role=$this->role('pharmacy-pharmacist');
        $edit=$this->permission('pharmacy.medications.tabs.seguranca.edit');
        $view=$this->permission('pharmacy.medications.tabs.seguranca.view');
        $this->assertTrue(Med::canEdit($p,Med::get($p,$id),'seguranca'));
        DB::table('unit_permission_overrides')->insert(['unit_id'=>1,'role_id'=>$role,'permission_id'=>$edit,'allowed'=>0]);
        $this->assertTrue(Med::canViewTab($p,'seguranca'));
        $this->assertFalse(Med::canEdit($p,Med::get($p,$id),'seguranca'));
        $this->fails(403,fn()=>Med::save($p,$id,1,'seguranca',[]));
        $this->fails(403,fn()=>Med::saveTogether($p,$id,1,0,Med::contextKey(WorkContext::current($p)),'save',['seguranca'=>[]],['seguranca'=>'1']));
        DB::table('unit_permission_overrides')->insert(['unit_id'=>1,'role_id'=>$role,'permission_id'=>$view,'allowed'=>0]);
        $this->assertFalse(Med::canViewTab($p,'seguranca'));
        $this->assertArrayNotHasKey('seguranca',Med::details($p,Med::get($p,$id)));
        $this->assertFalse(Med::canValidate($p));
        $this->assertSame(1,DB::table('pharmacy_medication_events')->count());
    }

    public function test_unchanged_medication_does_not_increment_version_or_create_event():void{
        $p=$this->actor('pharmacy-pharmacist',10);$this->select($p,'pharmacy-pharmacist');
        $id=Med::create($p,['name'=>'Produto QA','code'=>'SEM-MUDANCA']);
        $events=DB::table('pharmacy_medication_events')->where('medication_id',$id)->count();
        $this->assertFalse(Med::save($p,$id,1,'identificacao',['name'=>'Produto QA','code'=>'SEM-MUDANCA']));
        $this->assertSame(1,(int)Med::get($p,$id)->version);
        $this->assertSame($events,DB::table('pharmacy_medication_events')->where('medication_id',$id)->count());
        $this->invalid(fn()=>Med::saveTogether($p,$id,1,0,Med::contextKey(WorkContext::current($p)),'save',[],[]));
        $this->assertTrue(Med::save($p,$id,1,'identificacao',['name'=>'Produto QA revisado','code'=>'SEM-MUDANCA']));
        Med::transition($p,$id,2,'submitted');
        $review=\App\Services\PharmacyMedicationChanges::review($p,$id);
        $this->assertFalse($review['revision']);
        $name=collect($review['sections']['identificacao'])->firstWhere('field','name');
        $this->assertSame('Produto QA revisado',$name['after']);
        $this->assertNull($name['before']);
    }
}
