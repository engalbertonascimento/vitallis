<?php

namespace Tests\Feature;

use App\Models\{Network,Role,Unit,User};
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan,DB};
use Tests\TestCase;

final class RoleHomePageTest extends TestCase
{
    private User $user;
    private Role $role;
    private Unit $a;
    private Unit $b;
    private array $permissions=[];
    protected function setUp(): void
    {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||config('database.connections.sqlite.url'))
            throw new \RuntimeException('SQLite :memory: obrigatório.');
        DB::purge('sqlite');
        if(DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Banco de teste inválido.');
        $this->assertSame(0,Artisan::call('migrate',['--force'=>true]));
        $this->withoutVite();
        $n=Network::create(['name'=>'Rede Teste','active'=>true]);
        $this->a=Unit::create(['name'=>'A','network_id'=>$n->id,'active'=>true]);
        $this->b=Unit::create(['name'=>'B','network_id'=>$n->id,'active'=>true]);
        $this->role=Role::create(['name'=>'Médico','slug'=>'doctor','active'=>true,'scope_type'=>'global']);
        $this->user=User::create(['name'=>'Médico Teste','email'=>'home@example.test','password'=>'Definitiva!12345','active'=>true]);
        $this->user->roles()->attach($this->role->id,['active'=>true,'network_id'=>$n->id,'unit_id'=>$this->a->id]);
        foreach(['dashboard.view','patients.view','appointments.view','roles.view','unit_permissions.manage'] as $slug)
            $this->permissions[$slug]=DB::table('permissions')->insertGetId(['slug'=>$slug,'name'=>$slug]);
        $this->role->permissions()->attach([$this->permissions['patients.view'],$this->permissions['appointments.view']]);
    }
    private function contextQuery(?Unit $unit=null): array
    {
        $unit??=$this->a;return ['role'=>$this->role->id,'network_id'=>$unit->network_id,'unit_id'=>$unit->id];
    }
    private function login()
    {
        return $this->post(route('login.store'),['email'=>$this->user->email,'password'=>'Definitiva!12345']);
    }
    private function admin(): void
    {
        $role=Role::create(['name'=>'Administrador','slug'=>'vitallis-admin','active'=>true,'scope_type'=>'global']);
        $admin=User::create(['name'=>'Admin','email'=>'admin-home@example.test','password'=>'Definitiva!12345','active'=>true]);
        $admin->roles()->attach($role->id,['active'=>true]);
        $this->actingAs($admin)->withSession(['work.key'=>$role->id.'/0/0/0','vitallis_password_fingerprint'=>UserPasswordService::fingerprint($admin)]);
    }
    public function test_login_and_old_dashboard_fall_back_but_other_denied_routes_stay_forbidden(): void
    {
        $this->login()->assertRedirect(route('patients.index'));
        $this->get('/dashboard')->assertRedirect(route('patients.index'));
        $this->get('/')->assertRedirect(route('patients.index'));
        $this->getJson('/dashboard')->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }
    public function test_configured_page_is_used_then_individual_denial_falls_back(): void
    {
        DB::table('role_unit_home_pages')->insert(['role_id'=>$this->role->id,'unit_id'=>$this->a->id,'page_key'=>'appointments']);
        $this->login()->assertRedirect(route('appointments.index'));
        DB::table('user_permission_overrides')->insert(['user_id'=>$this->user->id,'unit_id'=>$this->a->id,
            'permission_id'=>$this->permissions['appointments.view'],'allowed'=>false]);
        $this->get('/dashboard')->assertRedirect(route('patients.index'));
        $this->get(route('appointments.index'))->assertForbidden();
    }
    public function test_home_settings_are_unit_specific_and_reject_ungranted_or_arbitrary_destinations(): void
    {
        $this->admin();$q=$this->contextQuery();
        $this->get(route('roles.home-page',$q))->assertOk()->assertSee('Página de entrada da função');
        $this->put(route('roles.update-home-page',$q),$q+['page_key'=>'appointments'])
            ->assertRedirect(route('roles.home-page',$q));
        $this->assertDatabaseHas('role_unit_home_pages',['role_id'=>$this->role->id,'unit_id'=>$this->a->id,'page_key'=>'appointments']);
        $this->assertDatabaseMissing('role_unit_home_pages',['role_id'=>$this->role->id,'unit_id'=>$this->b->id]);
        foreach(['dashboard','https://example.test'] as $invalid)
            $this->from(route('roles.home-page',$q))->put(route('roles.update-home-page',$q),$q+['page_key'=>$invalid,'previous'=>'appointments'])
                ->assertSessionHasErrors('page_key');
        $this->put(route('roles.update-home-page',$q),$q+['page_key'=>'automatic','previous'=>'appointments'])->assertRedirect();
        $this->assertDatabaseMissing('role_unit_home_pages',['role_id'=>$this->role->id,'unit_id'=>$this->a->id]);
    }
    public function test_no_page_available_redirects_to_safe_context_without_loop(): void
    {
        $this->role->permissions()->detach();
        $this->login()->assertRedirect(route('context.index'));
        $this->get('/dashboard')->assertRedirect(route('context.index'));
        $this->get(route('context.index'))->assertOk()->assertSee('não há uma tela inicial autorizada');
    }
    public function test_json_save_returns_fresh_revision_and_persisted_permissions(): void
    {
        $this->admin();$q=$this->contextQuery();
        $response=$this->get(route('roles.edit',$q))->assertOk();
        $revision=$response->viewData('revision');
        $url=route('roles.update-unit-permissions',$q);
        $first=$this->putJson($url,$q+['revision'=>$revision,'permissions'=>[$this->permissions['patients.view']=>'deny']])
            ->assertOk()->assertJsonPath('overrides.'.$this->permissions['patients.view'],'deny')->assertJsonStructure(['revision','defaults','overrides','ids']);
        $this->assertNotSame($revision,$first->json('revision'));
        $this->putJson($url,$q+['revision'=>$revision,'permissions'=>[]])->assertStatus(409);
        $this->putJson($url,$q+['revision'=>$first->json('revision'),'permissions'=>[$this->permissions['patients.view']=>'inherit']])->assertOk();
        $this->assertDatabaseMissing('unit_permission_overrides',['role_id'=>$this->role->id,'unit_id'=>$this->a->id,'permission_id'=>$this->permissions['patients.view']]);
    }
    public function test_non_admin_cannot_configure_home_page(): void
    {
        $this->login()->assertRedirect();
        $q=$this->contextQuery();
        $this->put(route('roles.update-home-page',$q),$q+['page_key'=>'appointments'])->assertForbidden();
    }
    public function test_home_context_selector_keeps_tab_and_never_changes_preferences(): void
    {
        $this->admin();
        $q=$this->contextQuery();
        DB::table('role_unit_home_pages')->insert(['role_id'=>$this->role->id,'unit_id'=>$this->a->id,'page_key'=>'appointments']);
        $this->get(route('roles.home-page',$q))->assertOk()
            ->assertSee('name="section" value="home"',false)
            ->assertSee('data-context-network',false)
            ->assertSee('data-context-unit',false)
            ->assertSee('data-context-role',false);
        $this->get(route('roles.index',['section'=>'home','network_id'=>$this->a->network_id]))
            ->assertOk()->assertViewIs('roles.home-context')->assertSee('Selecione a unidade.');
        $this->get(route('roles.index',['section'=>'home','network_id'=>$this->b->network_id,'unit_id'=>$this->b->id]))
            ->assertOk()->assertViewIs('roles.home-context');
        $this->get(route('roles.index',['section'=>'home','network_id'=>$this->b->network_id,'unit_id'=>$this->b->id,'role_id'=>$this->role->id]))
            ->assertRedirect(route('roles.home-page',$this->contextQuery($this->b)));
        $inactive=Role::create(['name'=>'Inativa','slug'=>'inactive-home-test','active'=>false,'scope_type'=>'global']);
        $this->get(route('roles.index',['section'=>'home','network_id'=>$this->b->network_id,'unit_id'=>$this->b->id,'role_id'=>$inactive->id]))
            ->assertForbidden();
        $this->assertDatabaseHas('role_unit_home_pages',['role_id'=>$this->role->id,'unit_id'=>$this->a->id,'page_key'=>'appointments']);
        $this->assertDatabaseMissing('role_unit_home_pages',['role_id'=>$this->role->id,'unit_id'=>$this->b->id]);
    }
}
