<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\PharmacyCatalog as Catalog;
use App\Services\{PharmacyAccess,WorkContext};
use App\Http\Middleware\{RequirePharmacyAccess,ResolveWorkContext};
use Database\Seeders\PharmacyPermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Route};
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class PharmacyCatalogTest extends TestCase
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
    public function test_technical_catalog_network_and_audit(): void {
        $u=$this->actor('pharmacy-pharmacist',10);
        $this->select($u,'pharmacy-pharmacist');
        $id=Catalog::create($u,'principios-ativos',['name'=>'Referência Á QA','network_id'=>2,'status'=>'inactive']);
        $this->assertSame(1,(int)Catalog::get($u,'principios-ativos',$id)->network_id);
        $this->assertSame('active',Catalog::get($u,'principios-ativos',$id)->status);
        $this->assertSame(1,Catalog::listing($u,'principios-ativos','referencia a')->total());
        try {Catalog::create($u,'principios-ativos',['name'=>'referencia a qa']);$this->fail('Duplicidade');}
        catch(\Illuminate\Validation\ValidationException $e){$this->assertArrayHasKey('name',$e->errors());}
        Catalog::update($u,'principios-ativos',$id,1,['name'=>'QA editada']);
        $this->fails(409,fn()=>Catalog::update($u,'principios-ativos',$id,1,['name'=>'QA antiga']));
        Catalog::changeStatus($u,'principios-ativos',$id,2,'inactive');
        $this->assertSame('inactive',Catalog::get($u,'principios-ativos',$id)->status);
        $this->assertSame(3,DB::table('catalog_reference_events')->where('entry_id',$id)->count());
        $this->fails(404,fn()=>Catalog::get($u,'categorias',$id));
        DB::table('unit_settings')->where('unit_id',2)->update(['has_pharmacy'=>1]);
        $this->select($u,'pharmacy-pharmacist',2);
        $this->assertSame($id,(int)Catalog::get($u,'principios-ativos',$id)->id);
        $other=$this->actor('pharmacy-pharmacist',11,3,2);
        $this->select($other,'pharmacy-pharmacist',3);
        $this->assertSame(0,Catalog::listing($other,'principios-ativos')->total());
        $this->fails(404,fn()=>Catalog::get($other,'principios-ativos',$id));
        $this->fails(404,fn()=>Catalog::update($other,'principios-ativos',$id,3,['name'=>'QA']));
        $this->fails(404,fn()=>Catalog::changeStatus($other,'principios-ativos',$id,3,'active'));
        $this->fails(404,fn()=>Catalog::history($other,'principios-ativos',$id));
        DB::table('unit_settings')->where('unit_id',3)->update(['has_pharmacy'=>0]);
        $this->fails(403,fn()=>Catalog::listing($other,'principios-ativos'));
    }
    public function test_manufacturer_and_supplier_separation(): void {
        $a=$this->actor('pharmacy-assistant',10);$p=$this->actor('pharmacy-pharmacist',11);$m=$this->actor('pharmacy-manager',12);
        $this->select($a,'pharmacy-assistant');
        $id=Catalog::create($a,'fabricantes',['name'=>'Fabricante QA']);
        $this->assertSame('pending',Catalog::get($a,'fabricantes',$id)->status);
        Catalog::update($a,'fabricantes',$id,1,['name'=>'Fabricante QA2']);
        $this->fails(403,fn()=>Catalog::changeStatus($a,'fabricantes',$id,2,'active'));
        $this->fails(403,fn()=>Catalog::create($a,'fornecedores',['name'=>'QA']));
        $this->fails(403,fn()=>Catalog::create($a,'categorias',['name'=>'QA']));
        $this->select($p,'pharmacy-pharmacist');
        Catalog::changeStatus($p,'fabricantes',$id,2,'active');
        $this->fails(403,fn()=>Catalog::create($p,'fornecedores',['name'=>'QA']));
        $this->select($a,'pharmacy-assistant');
        $this->fails(403,fn()=>Catalog::update($a,'fabricantes',$id,3,['name'=>'QA']));
        $this->select($m,'pharmacy-manager');
        Catalog::create($m,'fornecedores',['name'=>'Fornecedor QA']);
        $this->fails(403,fn()=>Catalog::create($m,'vias-de-administracao',['name'=>'QA']));
        $this->assertSame(1,Catalog::listing($m,'fornecedores')->total());
        $this->assertSame(1,Catalog::listing($m,'fabricantes')->total());
        $this->assertSame(1,DB::table('permissions')->where('slug','pharmacy.suppliers.manage')->count());
        $link=DB::table('permission_role')->where('permission_id',$this->permission('pharmacy.suppliers.manage'));
        $link->delete();(new \Database\Seeders\PharmacyCatalogPermissionSeeder)->run();
        $this->assertSame(0,$link->count());
    }
    public function test_all_nine_kinds_routes_and_pagination(): void {
        $u=$this->actor('pharmacy-pharmacist');$this->select($u,'pharmacy-pharmacist');
        $this->assertCount(9,Catalog::KINDS);
        foreach(array_keys(Catalog::KINDS) as $kind){
            $this->assertSame(0,Catalog::listing($u,$kind)->total());
            if(!in_array($kind,['fabricantes','fornecedores'],true))
                Catalog::create($u,$kind,['name'=>'Cadastro QA','code'=>'QA']);
        }
        for($i=0;$i<9;$i++)Catalog::create($u,'categorias',['name'=>'Item '.$i]);
        $list=Catalog::listing($u,'categorias');
        $this->assertSame(10,$list->total());$this->assertCount(8,$list->items());
        foreach(['index','create','store','edit','update','status','history'] as $name) {
            $route=Route::getRoutes()->getByName('pharmacy.catalog.'.$name);
            $this->assertNotNull($route);
            $this->assertContains(RequirePharmacyAccess::class.':pharmacy.view',$route->gatherMiddleware());
            $this->assertContains(RequirePharmacyAccess::class.':pharmacy.catalog.view',$route->gatherMiddleware());
        }
        $this->fails(404,fn()=>Catalog::listing($u,'desconhecido'));
        DB::table('user_permission_overrides')->insert(['user_id'=>$u->id,'unit_id'=>1,'permission_id'=>$this->permission('pharmacy.catalog.view'),'allowed'=>0]);
        $this->fails(403,fn()=>Catalog::listing($u,'categorias'));
    }
}
