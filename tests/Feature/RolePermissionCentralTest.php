<?php

namespace Tests\Feature;

use App\Http\Controllers\RolePermissionController as Controller;
use App\Models\{Role,Unit,User};
use App\Services\{FunctionalPermissionCatalog as Catalog,RolePermissionAccess as Access,RolePermissionTemplate,WorkContext};
use Database\Seeders\FunctionalPermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class RolePermissionCentralTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||config('database.connections.sqlite.url'))
            throw new \RuntimeException('SQLite :memory: obrigatório.');
        DB::purge('sqlite');
        if(DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Banco de teste inválido.');
        foreach([
            'users'=>'id INTEGER PRIMARY KEY, name TEXT, active BOOLEAN',
            'networks'=>'id INTEGER PRIMARY KEY, name TEXT, active BOOLEAN, deleted_at TEXT',
            'units'=>'id INTEGER PRIMARY KEY, name TEXT, network_id INTEGER, active BOOLEAN, deleted_at TEXT, city TEXT, state TEXT',
            'roles'=>'id INTEGER PRIMARY KEY, slug TEXT UNIQUE, name TEXT, description TEXT, scope_type TEXT, network_id INTEGER, unit_id INTEGER, system BOOLEAN, active BOOLEAN, deleted_at TEXT, created_at TEXT, updated_at TEXT',
            'permissions'=>'id INTEGER PRIMARY KEY, slug TEXT UNIQUE, name TEXT, description TEXT, created_at TEXT, updated_at TEXT',
            'role_user'=>'id INTEGER PRIMARY KEY, user_id INTEGER, role_id INTEGER, network_id INTEGER, unit_id INTEGER, active BOOLEAN',
            'permission_role'=>'id INTEGER PRIMARY KEY, role_id INTEGER, permission_id INTEGER, created_at TEXT, updated_at TEXT, UNIQUE(role_id,permission_id)',
            'unit_permission_overrides'=>'id INTEGER PRIMARY KEY, unit_id INTEGER, role_id INTEGER, permission_id INTEGER, allowed BOOLEAN, created_at TEXT, updated_at TEXT, UNIQUE(unit_id,role_id,permission_id)',
            'user_permission_overrides'=>'id INTEGER PRIMARY KEY, user_id INTEGER, unit_id INTEGER, permission_id INTEGER, allowed BOOLEAN, created_at TEXT, updated_at TEXT, UNIQUE(user_id,unit_id,permission_id)',
        ] as $table=>$fields)DB::statement("CREATE TABLE $table ($fields)");
        (require database_path('migrations/2026_12_25_180000_create_role_permission_events_table.php'))->up();
        DB::table('networks')->insert([['id'=>1,'name'=>'Rede A','active'=>1],['id'=>2,'name'=>'Rede B','active'=>1]]);
        foreach([1=>1,2=>1,3=>2] as $id=>$network)DB::table('units')->insert(['id'=>$id,'network_id'=>$network,'name'=>'Unidade '.$id,'active'=>1]);
        foreach([1=>'vitallis-admin',2=>'network-admin',3=>'unit-manager',4=>'doctor'] as $id=>$slug)
            DB::table('roles')->insert(['id'=>$id,'slug'=>$slug,'name'=>$slug,'scope_type'=>'global','active'=>1,'system'=>0]);
        DB::table('roles')->insert(['id'=>5,'slug'=>'local','name'=>'Função local','scope_type'=>'unit','network_id'=>1,'unit_id'=>1,'active'=>1]);
        foreach(['roles.view','roles.manage','unit_permissions.manage','medical_records.view','medical_records.supervise','pharmacy.medications.view','patients.view'] as $slug)
            DB::table('permissions')->insert(['slug'=>$slug,'name'=>$slug]);
        foreach([2,3] as $role)foreach(['roles.view','roles.manage','unit_permissions.manage'] as $slug)
            DB::table('permission_role')->insert(['role_id'=>$role,'permission_id'=>$this->perm($slug)]);
        DB::table('permission_role')->insert(['role_id'=>4,'permission_id'=>$this->perm('medical_records.view')]);
    }
    private function perm(string $slug): int{return (int)DB::table('permissions')->where('slug',$slug)->value('id');}
    private function actor(int $role,?int $network=null,?int $linkUnit=null,int $currentUnit=0): User
    {
        $id=10+$role;
        DB::table('users')->insert(['id'=>$id,'name'=>'QA','active'=>1]);
        DB::table('role_user')->insert(['id'=>$id,'user_id'=>$id,'role_id'=>$role,'network_id'=>$network,'unit_id'=>$linkUnit,'active'=>1]);
        $user=User::findOrFail($id);$this->actingAs($user);
        $r=request();$r->setUserResolver(fn()=>$user);$r->setLaravelSession(app('session.store'));
        WorkContext::activate($r,(object)['link_id'=>$id,'user_id'=>$id,'role_id'=>$role,'slug'=>Role::findOrFail($role)->slug,'network_id'=>$network??0,'unit_id'=>$currentUnit,'location_id'=>0]);
        return $user;
    }
    private function req(User $u,string $method,array $data): Request
    {
        $work=WorkContext::current($u);$r=Request::create('/funcoes-permissoes',$method,$data);
        $this->actingAs($u);app()->instance('request',$r);
        $r->setUserResolver(fn()=>$u);$r->setLaravelSession(app('session.store'));WorkContext::activate($r,$work);
        return $r;
    }
    private function renderData(User $u,int $role=4,int $unit=1,string $mode='unit'): array
    {
        return (new Controller)->edit($this->req($u,'GET',['unit_id'=>$unit,'mode'=>$mode]),Role::findOrFail($role))->getData();
    }
    private function expectRoleHttpStatus(int $code,callable $fn): void
    {
        try{$fn();$this->fail('Esperado bloqueio HTTP '.$code);}
        catch(HttpExceptionInterface $e){$this->assertSame($code,$e->getStatusCode());}
    }
    public function test_context_and_alphabetic_pagination_and_dynamic_catalog():void
    {
        $u=$this->actor(1);
        foreach(range(10,24) as $i)DB::table('roles')->insert(['id'=>$i,'slug'=>'role-'.$i,'name'=>sprintf('Função %02d',25-$i),'active'=>1,'scope_type'=>'global']);
        $list=(new Controller)->listing($this->req($u,'GET',['unit_id'=>1,'network_id'=>1,'q'=>'funcao']))->getData()['roles'];
        $this->assertSame(8,$list->count());$this->assertSame('Função 01',$list->first()->name);
        $this->assertGreaterThan(1,$list->lastPage());
        DB::table('permissions')->insert(['slug'=>'new_module.new_tab.view','name'=>'Nova aba']);
        $data=$this->renderData($u);
        $this->assertArrayHasKey('new_module',$data['groups']);
        $this->expectRoleHttpStatus(403,fn()=>(new Controller)->listing($this->req($u,'GET',['unit_id'=>1,'network_id'=>2])));
    }
    public function test_unit_changes_preserve_other_unit_and_default_and_reject_stale():void
    {
        $u=$this->actor(1);$id=$this->perm('medical_records.view');
        DB::table('unit_permission_overrides')->insert(['unit_id'=>2,'role_id'=>4,'permission_id'=>$id,'allowed'=>1]);
        $data=$this->renderData($u);$payload=['unit_id'=>1,'network_id'=>1,'revision'=>$data['revision'],'permissions'=>[$id=>'deny']];
        (new Controller)->update($this->req($u,'PUT',$payload),Role::findOrFail(4));
        $this->assertSame(0,(int)DB::table('unit_permission_overrides')->where('unit_id',1)->value('allowed'));
        $this->assertSame(1,(int)DB::table('unit_permission_overrides')->where('unit_id',2)->value('allowed'));
        $this->assertTrue(DB::table('permission_role')->where(['role_id'=>4,'permission_id'=>$id])->exists());
        $this->assertSame(1,DB::table('role_permission_events')->count());
        $this->expectRoleHttpStatus(409,fn()=>(new Controller)->update($this->req($u,'PUT',$payload),Role::findOrFail(4)));
        $payload['revision']=$this->renderData($u)['revision'];
        (new Controller)->update($this->req($u,'PUT',$payload),Role::findOrFail(4));
        $this->assertSame(1,DB::table('role_permission_events')->count());
        $payload['revision']=$this->renderData($u)['revision'];$payload['permissions'][$id]='inherit';
        (new Controller)->update($this->req($u,'PUT',$payload),Role::findOrFail(4));
        $this->assertFalse(DB::table('unit_permission_overrides')->where('unit_id',1)->exists());
    }
    public function test_limited_network_link_cannot_edit_other_unit_or_global_defaults_or_clear_reserved_override():void
    {
        $u=$this->actor(2,1,1,1);
        $this->assertSame([1],Access::units($u)->pluck('id')->map(fn($id)=>(int)$id)->all());
        $this->expectRoleHttpStatus(403,fn()=>$this->renderData($u,4,2));
        $this->expectRoleHttpStatus(403,fn()=>$this->renderData($u,4,1,'defaults'));
        $this->assertFalse(Access::createScope($u,'network',1,null));
        $this->assertFalse(Access::createScope($u,'global',null,null));
        $id=$this->perm('medical_records.supervise');
        DB::table('unit_permission_overrides')->insert(['unit_id'=>1,'role_id'=>4,'permission_id'=>$id,'allowed'=>0]);
        $v=$this->renderData($u);
        $this->expectRoleHttpStatus(403,fn()=>(new Controller)->update($this->req($u,'PUT',['unit_id'=>1,'revision'=>$v['revision'],'permissions'=>[$id=>'inherit']]),Role::findOrFail(4)));
        $this->assertSame(0,(int)DB::table('unit_permission_overrides')->where('permission_id',$id)->value('allowed'));
    }
    public function test_default_edit_is_separate_and_preserves_restricted_default_for_local_role(): void
    {
        $u=$this->actor(3,1,1,1);
        $local=Role::findOrFail(5);$restricted=$this->perm('medical_records.supervise');$ordinary=$this->perm('patients.view');
        DB::table('permission_role')->insert(['role_id'=>5,'permission_id'=>$restricted]);
        $data=$this->renderData($u,5,1,'defaults');
        (new Controller)->updateDefaults($this->req($u,'PUT',['unit_id'=>1,'revision'=>$data['revision'],'permissions'=>[$ordinary]]),$local);
        $this->assertTrue(DB::table('permission_role')->where(['role_id'=>5,'permission_id'=>$restricted])->exists());
        $this->assertTrue(DB::table('permission_role')->where(['role_id'=>5,'permission_id'=>$ordinary])->exists());
        $this->assertSame('defaults',DB::table('role_permission_events')->value('operation'));
    }
    public function test_registration_is_idempotent_and_preserves_legacy_denials():void
    {
        $parent=$this->perm('pharmacy.medications.view');
        DB::table('permission_role')->insert(['role_id'=>4,'permission_id'=>$parent]);
        DB::table('unit_permission_overrides')->insert(['permission_id'=>$parent,'role_id'=>4,'unit_id'=>1,'allowed'=>0]);
        DB::table('user_permission_overrides')->insert(['permission_id'=>$parent,'user_id'=>99,'unit_id'=>2,'allowed'=>1]);
        (new FunctionalPermissionSeeder)->run();
        $tab=$this->perm(Catalog::medicationSlug('seguranca','view'));
        $this->assertGreaterThan(0,$tab);
        $this->assertTrue(DB::table('permission_role')->where(['permission_id'=>$tab,'role_id'=>4])->exists());
        $this->assertSame(0,(int)DB::table('unit_permission_overrides')->where('permission_id',$tab)->value('allowed'));
        $this->assertSame(1,(int)DB::table('user_permission_overrides')->where('permission_id',$tab)->value('allowed'));
        $this->assertFalse(DB::table('permission_role')->where('permission_id',$this->perm('assets.view'))->exists());
        DB::table('permission_role')->where('permission_id',$tab)->delete();
        $count=DB::table('permissions')->count();(new FunctionalPermissionSeeder)->run();
        $this->assertSame($count,DB::table('permissions')->count());
        $this->assertFalse(DB::table('permission_role')->where('permission_id',$tab)->exists());
    }
    public function test_template_options_respect_scope_and_copy_only_role_permissions():void
    {
        $u=$this->actor(3,1,1,1);
        $ordinary=$this->perm('medical_records.view');$ordinary2=$this->perm('patients.view');$restricted=$this->perm('medical_records.supervise');
        DB::table('permission_role')->insert(['role_id'=>4,'permission_id'=>$restricted]);
        DB::table('unit_permission_overrides')->insert([
            ['unit_id'=>1,'role_id'=>4,'permission_id'=>$ordinary,'allowed'=>0],
            ['unit_id'=>1,'role_id'=>4,'permission_id'=>$ordinary2,'allowed'=>1],
            ['unit_id'=>2,'role_id'=>4,'permission_id'=>$ordinary,'allowed'=>1],
        ]);
        DB::table('user_permission_overrides')->insert(['unit_id'=>1,'user_id'=>$u->id,'permission_id'=>$restricted,'allowed'=>1]);
        foreach([[6,'other-unit','unit',1,2],[7,'other-network','network',2,null],[8,'same-network','network',1,null]] as [$id,$slug,$scope,$network,$unit])
            DB::table('roles')->insert(['id'=>$id,'slug'=>$slug,'name'=>$slug,'scope_type'=>$scope,'network_id'=>$network,'unit_id'=>$unit,'active'=>1]);
        $local=Role::findOrFail(5);$unit=Unit::findOrFail(1);
        $options=collect(RolePermissionTemplate::options($u,'unit',$local,$unit))->keyBy('id');
        $this->assertFalse($options->has(1));$this->assertFalse($options->has(5));$this->assertFalse($options->has(6));$this->assertFalse($options->has(7));$this->assertTrue($options->has(8));
        $this->assertSame([$ordinary2],$options[4]['allowed']);
        $defaults=collect(RolePermissionTemplate::options($u,'defaults',$local,$unit))->keyBy('id');
        $this->assertSame([$ordinary],$defaults[4]['allowed']); // Sem exceção de unidade ou usuário.
        $this->assertSame([],RolePermissionTemplate::options($u,'defaults',Role::findOrFail(4),$unit));
        $this->assertSame([],RolePermissionTemplate::options($u,'unit',$local,Unit::findOrFail(2)));
        $this->assertSame(3,DB::table('unit_permission_overrides')->count());
        $this->assertSame(0,DB::table('role_permission_events')->count());
        $create=collect(RolePermissionTemplate::options($u,'create'))->keyBy('id');
        $this->assertTrue($create->has(5));$this->assertFalse($create->has(6));$this->assertFalse($create->has(7));
        $this->assertFalse(RolePermissionTemplate::compatible($local,'global',null,null));
        $this->assertFalse(RolePermissionTemplate::compatible($local,'network',1,null));
        $this->assertTrue(RolePermissionTemplate::compatible($local,'unit',1,1));
    }
    public function test_new_clinical_tab_permissions_are_catalogued_without_automatic_grants():void
    {
        $u=$this->actor(1);
        DB::table('permissions')->insert(['slug'=>'medical_records.nutrition.view','name'=>'Consultar nutrição']);
        (new FunctionalPermissionSeeder)->run();
        $data=$this->renderData($u);
        $sections=$data['groups']['medical_records']['sections'];
        $this->assertArrayHasKey('nutrition',$sections);
        $this->assertSame('Evoluções',$sections['evolutions']['label']);
        $this->assertSame('Problemas e alergias',$sections['conditions']['label']);
        $this->assertSame('Cadastro e anexos',$sections['registration']['label']);
        $this->assertFalse(DB::table('permission_role')->where('permission_id',$this->perm('medical_records.nutrition.view'))->exists());
        $this->assertFalse(DB::table('permission_role')->where('permission_id',$this->perm('medical_records.evolutions.view'))->exists());
    }
}
