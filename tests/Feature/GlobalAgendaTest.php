<?php

namespace Tests\Feature;

use App\Models\{Network,Role,Schedule,Unit,User};
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan,DB};
use Tests\TestCase;

final class GlobalAgendaTest extends TestCase
{
    private User $admin;
    private Role $adminRole;
    private Unit $a;
    private Unit $b;
    private Schedule $scheduleA;
    private Schedule $scheduleB;
    protected function setUp(): void
    {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||config('database.connections.sqlite.url'))
            throw new \RuntimeException('SQLite :memory: obrigatório.');
        DB::purge('sqlite');
        if(DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Banco de teste inválido.');
        $this->assertSame(0,Artisan::call('migrate',['--force'=>true]));
        $this->withoutVite();
        $this->adminRole=Role::create(['name'=>'Administrador','slug'=>'vitallis-admin','active'=>true,'scope_type'=>'global']);
        $this->admin=User::create(['name'=>'Admin agenda','email'=>'agenda-admin@example.test','password'=>'Definitiva!12345','active'=>true]);
        $this->admin->roles()->attach($this->adminRole->id,['active'=>true]);
        $networkA=Network::create(['name'=>'Rede A','active'=>true]);
        $networkB=Network::create(['name'=>'Rede B','active'=>true]);
        $this->a=Unit::create(['name'=>'Unidade A','network_id'=>$networkA->id,'active'=>true]);
        $this->b=Unit::create(['name'=>'Unidade B','network_id'=>$networkB->id,'active'=>true]);
        $this->scheduleA=$this->schedule($this->a,'Grade A');
        $this->scheduleB=$this->schedule($this->b,'Grade B');
        $this->actingAs($this->admin)->withSession(['work.key'=>$this->adminRole->id.'/0/0/0','vitallis_password_fingerprint'=>UserPasswordService::fingerprint($this->admin)]);
    }
    private function schedule(Unit $unit,string $name): Schedule
    {
        return Schedule::create(['network_id'=>$unit->network_id,'unit_id'=>$unit->id,'professional_user_id'=>$this->admin->id,
            'name'=>$name,'starts_on'=>now()->subDay()->toDateString(),'weekday'=>now()->dayOfWeek,
            'starts_at'=>'08:00:00','ends_at'=>'12:00:00','active'=>true]);
    }
    public function test_global_admin_without_unit_sees_selector_and_no_records(): void
    {
        // A última unidade salva não pode ser usada implicitamente como contexto global.
        DB::table('user_contexts')->insert(['user_id'=>$this->admin->id,'network_id'=>$this->b->network_id,'unit_id'=>$this->b->id]);
        $response=$this->get(route('appointments.index'))->assertOk()->assertSee('Contexto da consulta')
            ->assertSee('Selecione uma rede e uma unidade')->assertDontSee('Novo agendamento');
        $this->assertNull($response->viewData('context'));
        $this->assertCount(0,$response->viewData('schedules'));
        $this->assertNull(session('active_unit_id'));
        $this->assertDatabaseHas('user_contexts',['user_id'=>$this->admin->id,'unit_id'=>$this->b->id]);
    }
    public function test_global_consultation_filters_unit_and_preserves_global_context(): void
    {
        $response=$this->get(route('appointments.index',['network_id'=>$this->a->network_id,'unit_id'=>$this->a->id]))
            ->assertOk()->assertSee('Consulta administrativa')->assertDontSee('Novo agendamento')
            ->assertSessionHas('work.key',$this->adminRole->id.'/0/0/0');
        $this->assertEquals([$this->scheduleA->id],$response->viewData('schedules')->pluck('id')->all());
        $this->assertNull(session('active_unit_id'));
        $this->assertDatabaseMissing('user_contexts',['user_id'=>$this->admin->id]);
        $this->get(route('appointments.create',['network_id'=>$this->a->network_id,'unit_id'=>$this->a->id]))->assertForbidden();
    }
    public function test_global_consultation_rejects_wrong_network_and_inactive_unit(): void
    {
        $this->get(route('appointments.index',['network_id'=>$this->a->network_id,'unit_id'=>$this->b->id]))->assertForbidden();
        $this->b->update(['active'=>false]);
        $this->get(route('appointments.index',['network_id'=>$this->b->network_id,'unit_id'=>$this->b->id]))->assertForbidden();
    }
    public function test_operational_user_ignores_foreign_consultation_query(): void
    {
        $role=Role::create(['name'=>'Médico','slug'=>'doctor','active'=>true,'scope_type'=>'global']);
        $user=User::create(['name'=>'Médico agenda','email'=>'agenda-doctor@example.test','password'=>'Definitiva!12345','active'=>true]);
        $permission=DB::table('permissions')->insertGetId(['name'=>'Agenda','slug'=>'appointments.view']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role->id,['active'=>true,'network_id'=>$this->a->network_id,'unit_id'=>$this->a->id]);
        $this->actingAs($user)->withSession(['work.key'=>$role->id.'/'.$this->a->network_id.'/'.$this->a->id.'/0','vitallis_password_fingerprint'=>UserPasswordService::fingerprint($user)]);
        $response=$this->get(route('appointments.index',['network_id'=>$this->b->network_id,'unit_id'=>$this->b->id]))
            ->assertOk()->assertDontSee('Contexto da consulta');
        $this->assertEquals([$this->scheduleA->id],$response->viewData('schedules')->pluck('id')->all());
    }
}
