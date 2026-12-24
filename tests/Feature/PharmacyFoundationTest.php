<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\{PharmacyAccess,WorkContext};
use App\Http\Middleware\{RequirePharmacyAccess,ResolveWorkContext};
use Database\Seeders\PharmacyPermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Route};
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class PharmacyFoundationTest extends TestCase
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
    }
    private function actor(string $role, int $id=10, ?int $unit=null): User
    {
        $user=new User();$user->id=$id;$user->active=true;
        DB::table('role_user')->insert(['user_id'=>$id,'role_id'=>$this->role($role),
            'unit_id'=>$unit,'network_id'=>1,'active'=>true]);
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

    public function test_matrix_and_role_specific_actions(): void
    {
        $assistant=$this->actor('pharmacy-assistant',10);
        $doctor=$this->actor('pharmacy-pharmacist',11);
        $manager=$this->actor('pharmacy-manager',12);
        foreach ([[$assistant,'pharmacy-assistant'],[$doctor,'pharmacy-pharmacist'],[$manager,'pharmacy-manager']] as [$user,$slug]) {
            $this->select($user,$slug);
            foreach (PharmacyPermissionSeeder::definitions() as $permission=>$label)
                $this->assertSame(in_array($permission,PharmacyPermissionSeeder::matrix()[$slug],true),$user->hasPermission($permission),$slug.' '.$permission);
            $this->assertTrue($user->hasPermission('dashboard.view'));
        }
        $this->assertTrue($manager->hasPermission('pharmacy.purchases.request'));
        $this->assertFalse($manager->hasPermission('pharmacy.movements.create'));
        $this->assertFalse($manager->hasPermission('pharmacy.dispensing.execute'));
        $this->select($assistant,'pharmacy-assistant');
        $this->assertFalse($assistant->hasPermission('pharmacy.purchases.request'));
        $this->assertFalse($assistant->hasPermission('pharmacy.inventory.approve'));
        $this->assertFalse($assistant->hasPermission('pharmacy.dispensing.execute'));
    }
    public function test_disabled_and_other_network_not_selectable_and_reactivation_preserves_link(): void
    {
        $u=$this->actor('pharmacy-manager');
        $this->assertSame([1],array_column(WorkContext::options($u->id),'unit_id'));
        $this->select($u,'pharmacy-manager');
        $this->assertFalse($u->hasPermission('pharmacy.view',2,3));
        DB::table('unit_settings')->where('unit_id',1)->update(['has_pharmacy'=>0]);
        $this->assertSame([],WorkContext::options($u->id));
        $this->assertFalse($u->hasPermission('pharmacy.view'));
        $this->forbidden($u);
        $this->assertSame(1,DB::table('role_user')->where('active',1)->count());
        DB::table('unit_settings')->where('unit_id',1)->update(['has_pharmacy'=>1]);
        $this->assertSame([1],array_column(WorkContext::options($u->id),'unit_id'));
        $this->assertTrue($u->hasPermission('pharmacy.view'));
    }
    public function test_overrides_and_multiple_roles_do_not_bypass_gate(): void
    {
        $u=$this->actor('pharmacy-assistant');
        $this->actor('pharmacy-manager',10);
        $this->select($u,'pharmacy-assistant');
        $this->assertFalse($u->hasPermission('pharmacy.purchases.request'));
        DB::table('user_permission_overrides')->insert(['user_id'=>10,'unit_id'=>1,
            'permission_id'=>$this->permission('pharmacy.purchases.request'),'allowed'=>1]);
        $this->assertTrue($u->hasPermission('pharmacy.purchases.request')); // override configurável
        DB::table('unit_settings')->where('unit_id',1)->update(['has_pharmacy'=>0]);
        $this->assertFalse($u->hasPermission('pharmacy.purchases.request'));
        $this->forbidden($u,'pharmacy.purchases.request');
    }
    public function test_route_guard_and_dispensing_setting(): void
    {
        $route=Route::getRoutes()->getByName('pharmacy.index');
        $this->assertNotNull($route);
        $this->assertContains('auth',$route->middleware());
        $this->assertContains(RequirePharmacyAccess::class.':pharmacy.view',$route->middleware());
        $u=$this->actor('pharmacy-pharmacist');
        $this->forbidden($u); // sem contexto
        $this->select($u,'pharmacy-pharmacist');
        request()->setUserResolver(fn()=>$u);
        $this->assertSame('OK',(new RequirePharmacyAccess)->handle(request(),fn()=>response('OK'))->getContent());
        $this->assertTrue($u->hasPermission('pharmacy.dispensing.execute'));
        DB::table('unit_settings')->where('unit_id',1)->update(['has_medication_dispensing'=>0]);
        $this->assertFalse($u->hasPermission('pharmacy.dispensing.execute'));
        $this->assertTrue($u->hasPermission('pharmacy.view'));
        $this->assertNotContains('Dispensação',PharmacyAccess::sections($u));
        $this->forbidden($u,'pharmacy.dispensing.execute');
        $u->active=false;
        $this->forbidden($u);
    }
    public function test_seeder_does_not_restore_permissions_or_change_existing_roles(): void
    {
        $id=$this->role('pharmacy-manager');
        $p=$this->permission('pharmacy.purchases.request');
        DB::table('permission_role')->where(['role_id'=>$id,'permission_id'=>$p])->delete();
        DB::table('roles')->where('id',$id)->update(['active'=>0,'name'=>'Personalizado']);
        $before=DB::table('permission_role')->count();
        (new PharmacyPermissionSeeder)->run();
        $this->assertSame($before,DB::table('permission_role')->count());
        $this->assertFalse(DB::table('permission_role')->where(['role_id'=>$id,'permission_id'=>$p])->exists());
        $this->assertSame('Personalizado',DB::table('roles')->where('id',$id)->value('name'));
        $this->assertEquals(0,DB::table('roles')->where('id',$id)->value('active'));
        $this->assertCount(3,DB::table('roles')->get());
        $this->assertCount(count(PharmacyPermissionSeeder::definitions())+1,DB::table('permissions')->get());
    }
    public function test_global_admin_without_unit_cannot_open_pharmacy_and_other_role_remains_available(): void
    {
        $id=DB::table('roles')->insertGetId(['slug'=>'vitallis-admin','name'=>'Administrador','scope_type'=>'global','system'=>true,'active'=>true]);
        DB::table('role_user')->insert(['user_id'=>20,'role_id'=>$id,'active'=>true]);
        $u=new User();$u->id=20;$u->active=true;
        $this->select($u,'vitallis-admin',0);
        $this->assertTrue($u->isVitallisAdmin());
        $this->assertFalse($u->hasPermission('pharmacy.view'));
        $this->forbidden($u);
        $id=DB::table('roles')->insertGetId(['slug'=>'doctor','name'=>'Médico','scope_type'=>'global','active'=>true]);
        $u=$this->actor('doctor',21);
        $this->assertSame([1,2,4],array_column(collect(WorkContext::options($u->id))->sortBy('unit_id')->values()->all(),'unit_id'));
    }
}
