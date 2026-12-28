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

final class PharmacyAdjustmentsTest extends TestCase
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
            'user_contexts'=>'user_id INTEGER PRIMARY KEY, network_id INTEGER, unit_id INTEGER, selected_at TEXT, updated_at TEXT, created_at TEXT',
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
    }
    private function actor(string $role, int $id=10, ?int $unit=null,int $network=1): User
    {
        $user=new User();$user->id=$id;$user->active=true;
        DB::table('users')->insert(['id'=>$id,'name'=>'QA']);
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
    public function test_navigation_and_read_only_permissions(): void
    {
        $p=$this->actor('pharmacy-pharmacist',10);
        $this->select($p,'pharmacy-pharmacist');
        $id=Med::create($p,['name'=>'QA local','code'=>'QA-1']);
        $this->reference(1,'categorias','Categoria local');
        $this->reference(2,'categorias','Categoria externa');
        $service=\App\Services\PharmacyNavigation::class;
        $nav=$service::navigation($p);
        $this->assertTrue($nav['medications']);$this->assertCount(9,$nav['catalog']);$this->assertCount(2,$nav);
        auth()->setUser($p);
        $menu=view('pharmacy.sidebar')->render();
        $this->assertStringContainsString('Medicamentos',$menu);
        $this->assertStringNotContainsString('Gestão farmacêutica',$menu);
        $this->assertStringNotContainsString('Painel da farmácia',$menu);
        $this->assertStringNotContainsString('aria-disabled',$menu);
        $this->assertSame(1,substr_count($menu,'data-vt-config-link'));
        $this->assertStringContainsString('Cadastros auxiliares',$menu);
        $this->assertStringNotContainsString('<span>Cadastros</span>',$menu);
        $this->assertStringContainsString('href="'.route('pharmacy.catalog.index','principios-ativos').'"',$menu);
        $a=$this->actor('pharmacy-assistant',12);
        $this->select($a,'pharmacy-assistant');
        $this->assertFalse(Med::canEdit($a,Med::get($a,$id),'seguranca'));
        $this->assertFalse(\App\Services\PharmacyCatalog::canEdit($a,'fornecedores'));
        $html=view('pharmacy.medications.field',['name'=>'test','label'=>'Teste','value'=>'0','editable'=>false])->render();
        $this->assertStringContainsString('>0</div>',$html);
        $this->assertStringNotContainsString('<input',$html);
        $this->assertStringNotContainsString('<select',$html);
        $this->fails(403,fn()=>Med::save($a,$id,1,'seguranca',[]));
        DB::table('user_permission_overrides')->insert(['user_id'=>$a->id,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.medications.view'),'allowed'=>0]);
        $this->assertArrayNotHasKey('medications',$service::navigation($a));
        $this->fails(403,fn()=>Med::listing($a));
        DB::table('unit_settings')->where('unit_id',1)->update(['has_pharmacy'=>0]);
        $this->assertSame([],$service::navigation($a));
    }

    private function terminal(string $name,string $body): void
    {
        // Substitui apenas o render da página final, mantendo URI, nome e middleware reais.
        $route=Route::getRoutes()->getByName($name);
        $this->assertNotNull($route);
        $action=$route->getAction();
        unset($action['controller']);
        $action['uses']=fn()=>response($body);
        $route->setAction($action);
    }

    private function httpContext(User $user,string $role,int $unit=1): void
    {
        $row=collect(WorkContext::options($user->id))->first(fn($r)=>$r->slug===$role&&$r->unit_id===$unit);
        $this->assertNotNull($row);
        // A fixture não possui tabela de segurança de senha. Todo RBAC e contexto permanecem ativos.
        $this->withoutMiddleware(\App\Http\Middleware\EnforcePasswordSecurity::class);
        $this->actingAs($user)->withSession(['work.key'=>WorkContext::key($row),'active_unit_id'=>$unit]);
    }

    public function test_http_entry_and_dashboard_for_each_pharmacy_role(): void
    {
        app(\Illuminate\Contracts\Http\Kernel::class)->bootstrap();
        $router=app('router');
        $this->assertContains(ResolveWorkContext::class,$router->getMiddlewareGroups()['web'] ?? []);
        foreach(['dashboard','context.index','context.update','pharmacy.index','pharmacy.medications.index','pharmacy.catalog.index'] as $name){
            $route=$router->getRoutes()->getByName($name);
            $this->assertNotNull($route);
            $this->assertContains(ResolveWorkContext::class,$router->gatherRouteMiddleware($route));
        }
        $this->terminal('pharmacy.medications.index','TERMINAL MEDICAMENTOS');
        foreach(['pharmacy-pharmacist','pharmacy-assistant','pharmacy-manager'] as $i=>$role){
            $user=$this->actor($role,20+$i);
            $this->httpContext($user,$role);
            $this->get('/')->assertRedirect(route('pharmacy.medications.index'));
            $this->get(route('dashboard'))->assertRedirect(route('pharmacy.medications.index'));
            $this->get(route('pharmacy.index'))->assertRedirect(route('pharmacy.medications.index'));
            $this->get(route('pharmacy.medications.index'))->assertOk()->assertSee('TERMINAL MEDICAMENTOS');
            // O menu real deve ocultar Dashboard, mesmo mantendo sua concessão original.
            $this->assertTrue($user->hasPermission('dashboard.view'));
            $this->assertStringNotContainsString('href="'.route('dashboard').'"',view('partials.sidebar')->render());
        }
    }

    public function test_http_fallbacks_respect_overrides_and_do_not_loop(): void
    {
        $this->terminal('pharmacy.catalog.index','TERMINAL CADASTROS');
        $this->terminal('context.index','TERMINAL CONTEXTO');
        $user=$this->actor('pharmacy-pharmacist',20);
        $this->httpContext($user,'pharmacy-pharmacist');
        foreach(['dashboard.view','pharmacy.medications.view'] as $slug)DB::table('user_permission_overrides')->insert(['user_id'=>$user->id,'unit_id'=>1,'permission_id'=>$this->permission($slug),'allowed'=>0]);
        $destination=route('pharmacy.catalog.index','principios-ativos');
        $this->get(route('dashboard'))->assertRedirect($destination);
        $this->get(route('pharmacy.index'))->assertRedirect($destination);
        $this->get($destination)->assertOk()->assertSee('TERMINAL CADASTROS');
        $this->get(route('pharmacy.medications.index'))->assertForbidden();
        DB::table('user_permission_overrides')->insert(['user_id'=>$user->id,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.catalog.view'),'allowed'=>0]);
        $this->get(route('dashboard'))->assertRedirect(route('context.index'));
        $this->get(route('pharmacy.index'))->assertRedirect(route('context.index'));
        $this->get(route('context.index'))->assertOk()->assertSee('TERMINAL CONTEXTO');
        DB::table('unit_settings')->where('unit_id',1)->update(['has_pharmacy'=>0]);
        $this->get(route('dashboard'))->assertRedirect(route('context.index'));
        $this->get(route('pharmacy.index'))->assertForbidden();
    }

    public function test_http_context_switch_and_original_dashboard_for_other_role(): void
    {
        $this->terminal('dashboard','DASHBOARD ORIGINAL');
        $user=$this->actor('pharmacy-pharmacist',20);
        $otherRole=DB::table('roles')->insertGetId(['slug'=>'doctor-qa','name'=>'Médico QA','scope_type'=>'global','active'=>1]);
        DB::table('permission_role')->insert(['role_id'=>$otherRole,'permission_id'=>$this->permission('dashboard.view')]);
        DB::table('role_user')->insert(['user_id'=>$user->id,'role_id'=>$otherRole,'network_id'=>1,'unit_id'=>1,'active'=>1]);
        $this->httpContext($user,'pharmacy-pharmacist');
        $values=['network_id'=>1,'unit_id'=>1,'location_id'=>0];
        $this->put(route('context.update'),$values+['role_id'=>$otherRole])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('DASHBOARD ORIGINAL');
        $this->assertStringContainsString('href="'.route('dashboard').'"',view('partials.sidebar')->render());
        $this->put(route('context.update'),$values+['role_id'=>$this->role('pharmacy-pharmacist')])->assertRedirect(route('pharmacy.medications.index'));
        $this->get(route('dashboard'))->assertRedirect(route('pharmacy.medications.index'));
    }

}
