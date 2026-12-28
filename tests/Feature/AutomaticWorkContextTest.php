<?php

namespace Tests\Feature;

use App\Models\{Network,Role,Unit,User};
use Illuminate\Support\Facades\{Artisan,DB};
use Tests\TestCase;

final class AutomaticWorkContextTest extends TestCase
{
    private User $user;
    private Role $role;
    private Network $network;
    private Unit $a;
    private Unit $b;
    private int $sectorA;
    private int $sectorB;

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('SQLite :memory: obrigatório.');
        }
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Banco de teste inválido.');
        }
        $this->assertSame(0, Artisan::call('migrate', ['--force'=>true]));
        $this->withoutVite();
        $this->user=User::create(['name'=>'Médico Teste','email'=>'contexto@example.test',
            'password'=>'Definitiva!12345','active'=>true]);
        $this->role=Role::create(['name'=>'Médico','slug'=>'doctor','scope_type'=>'global','active'=>true]);
        $permission=DB::table('permissions')->insertGetId(['slug'=>'dashboard.view','name'=>'Painel']);
        $this->role->permissions()->attach($permission);
        $this->network=Network::create(['name'=>'Rede teste','active'=>true]);
        $this->a=Unit::create(['name'=>'Unidade A','network_id'=>$this->network->id,'active'=>true]);
        $this->b=Unit::create(['name'=>'Unidade B','network_id'=>$this->network->id,'active'=>true]);
        $this->user->roles()->attach($this->role->id,['network_id'=>$this->network->id,'unit_id'=>null,'active'=>true]);
        $this->sectorA=$this->sector($this->a,'Consultório A',true);
        $this->sectorB=$this->sector($this->a,'Consultório B',true);
        $this->sector($this->a,'000 Não vinculado',false);
    }

    private function sector(Unit $unit,string $name,bool $linked): int
    {
        $id=DB::table('service_locations')->insertGetId([
            'unit_id'=>$unit->id,'name'=>$name,'type'=>'office','active'=>true,
        ]);
        if($linked) DB::table('service_location_user')->insert([
            'service_location_id'=>$id,'user_id'=>$this->user->id,'active'=>true,
        ]);
        return $id;
    }

    private function login()
    {
        return $this->post(route('login.store'),['email'=>$this->user->email,'password'=>'Definitiva!12345']);
    }

    private function saved(Unit $unit): void
    {
        DB::table('user_contexts')->updateOrInsert(['user_id'=>$this->user->id],[
            'network_id'=>$unit->network_id,'unit_id'=>$unit->id,'selected_at'=>now(),
        ]);
    }

    private function key(Unit $unit,int $sector): string
    {
        return implode('/',[$this->role->id,$unit->network_id,$unit->id,$sector]);
    }

    public function test_multi_sector_login_opens_dashboard_with_authorized_context(): void
    {
        $this->login()->assertRedirect('/dashboard')
            ->assertSessionHas('work.key',$this->key($this->a,$this->sectorA))
            ->assertSessionHas('active_role_id',$this->role->id)
            ->assertSessionHas('active_unit_id',$this->a->id)
            ->assertSessionHas('active_service_location_id',$this->sectorA);
        $this->get('/dashboard')->assertOk()->assertDontSee("if(!document.getElementById('vit-profile'))show();",false);
        $this->assertDatabaseHas('user_contexts',['user_id'=>$this->user->id,'unit_id'=>$this->a->id]);
        // A troca manual continua disponível e só usa opções autorizadas.
        $this->put(route('context.update'),[
            'role_id'=>$this->role->id,'network_id'=>$this->network->id,'unit_id'=>$this->a->id,'location_id'=>$this->sectorB,
        ])->assertRedirect(route('dashboard'))->assertSessionHas('work.key',$this->key($this->a,$this->sectorB));
        $this->put(route('context.update'),[
            'role_id'=>$this->role->id,'network_id'=>$this->network->id,'unit_id'=>$this->a->id,'location_id'=>999999,
        ])->assertForbidden()->assertSessionHas('work.key',$this->key($this->a,$this->sectorB));
    }

    public function test_login_prefers_previous_authorized_unit_and_ignores_stale_session(): void
    {
        $this->saved($this->b);
        $this->withSession(['work.key'=>'999/999/999/999','active_service_location_id'=>999]);
        $this->login()->assertRedirect('/dashboard')
            ->assertSessionHas('work.key',$this->key($this->b,0))
            ->assertSessionHas('active_unit_id',$this->b->id);
        $this->assertNull(session('active_service_location_id'));
    }

    public function test_revoked_previous_unit_is_never_restored(): void
    {
        $this->saved($this->b);
        $this->b->update(['active'=>false]);
        $this->login()->assertRedirect('/dashboard')->assertSessionHas('work.key',$this->key($this->a,$this->sectorA));
        $this->assertDatabaseHas('user_contexts',['user_id'=>$this->user->id,'unit_id'=>$this->a->id]);
    }

    public function test_no_authorized_context_blocks_access_without_modal(): void
    {
        $this->saved($this->a);
        DB::table('role_user')->where('user_id',$this->user->id)->update(['active'=>false]);
        $this->login()->assertRedirect(route('context.index'))->assertSessionMissing('work.key');
        $this->get(route('context.index'))->assertOk()->assertSee('Nenhum contexto de trabalho autorizado')
            ->assertDontSee('id="vc-dialog"',false);
        $this->get('/dashboard')->assertRedirect(route('context.index'));
    }

    public function test_global_admin_enters_without_unit(): void
    {
        $admin=Role::create(['name'=>'Administrador Vitallis','slug'=>'vitallis-admin','scope_type'=>'global','active'=>true]);
        $this->user->roles()->attach($admin->id,['active'=>true]);
        $this->login()->assertRedirect('/dashboard')->assertSessionHas('work.key',$admin->id.'/0/0/0');
        $this->assertNull(session('active_unit_id'));
    }

    public function test_forced_password_still_precedes_context_initialization(): void
    {
        $this->user->forceFill(['must_change_password'=>true,'temporary_password_expires_at'=>now()->addHour()])->save();
        $this->login()->assertRedirect(route('password.change'))->assertSessionMissing('work.key');
        $this->assertDatabaseMissing('user_contexts',['user_id'=>$this->user->id]);
    }
}
