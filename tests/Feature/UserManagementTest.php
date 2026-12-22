<?php

namespace Tests\Feature;

use App\Models\{User,Role,Network,Unit};
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan,DB,Hash};
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        // Never run migrations against the developer's real SQLite.
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:',
            'database.connections.sqlite.url'=>null,'session.driver'=>'array','cache.default'=>'array']);
        DB::purge('sqlite');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        Artisan::call('migrate',['--force'=>true]);
        Artisan::call('db:seed',['--force'=>true]);
        $this->withoutVite();
        $this->admin=User::create(['name'=>'Admin Teste','email'=>'admin@example.test','password'=>'Definitiva!12345','active'=>true]);
        $this->admin->roles()->attach(Role::whereSlug('vitallis-admin')->firstOrFail()->id,['active'=>true]);
        $this->actingAs($this->admin)->withSession(['vitallis_password_fingerprint'=>UserPasswordService::fingerprint($this->admin)]);
    }

    public function test_cadastro_e_edicao_com_multiplos_vinculos(): void
    {
        $network=Network::create(['name'=>'Rede teste','active'=>true]);
        $a=Unit::create(['name'=>'Unidade A','network_id'=>$network->id,'active'=>true]);
        $b=Unit::create(['name'=>'Unidade B','network_id'=>$network->id,'active'=>true]);
        $doctor=Role::whereSlug('doctor')->firstOrFail();
        $links=[
            ['role_id'=>$doctor->id,'network_id'=>$network->id,'unit_id'=>$a->id],
            ['role_id'=>$doctor->id,'network_id'=>$network->id,'unit_id'=>$b->id],
        ];
        $registration=['council'=>'CRM','registration_number'=>'TEST123','registration_state'=>'BA','active'=>'1'];
        $payload=['name'=>'Medico Teste','email'=>'medico@example.test','password_mode'=>'automatic','links'=>$links,
            'profile'=>['cpf'=>'12345678909'],'registrations'=>[$registration]];
        $this->get(route('users.create'))->assertOk();
        $this->post(route('users.store'),$payload)->assertOk();
        $user=User::whereEmail('medico@example.test')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertSame(2,$user->roles()->wherePivot('active',true)->count());
        $this->assertSame('CRM',$user->professionalRegistrations()->firstOrFail()->council);
        $payload['registrations'][0]['id']=$user->professionalRegistrations()->firstOrFail()->id;
        $payload['links']=[$links[0]];
        $this->put(route('users.update',$user),$payload)->assertRedirect(route('users.index'));
        $this->assertSame(1,$user->roles()->wherePivot('active',true)->count());
        $this->assertSame(1,$user->roles()->wherePivot('active',false)->count());
        $this->get(route('users.edit',$user))->assertOk();
    }

    public function test_reset_e_troca_obrigatoria(): void
    {
        $user=User::create(['name'=>'Usuario Teste','email'=>'user@example.test','password'=>'Anterior!12345','active'=>true]);
        $this->post(route('users.reset-password',$user),[
            'reason'=>'Teste de homologacao','password_mode'=>'manual','password'=>'Temporaria!12345','password_confirmation'=>'Temporaria!12345',
        ])->assertOk();
        $user->refresh();
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('Temporaria!12345',$user->password));
        $this->assertSame(1,$user->passwordResetLogs()->count());
        $this->actingAs($user)->withSession(['vitallis_password_fingerprint'=>UserPasswordService::fingerprint($user)]);
        $this->get('/dashboard')->assertRedirect(route('password.change'));
        $this->post(route('password.change.store'),['current_password'=>'Temporaria!12345','password'=>'Anterior!12345','password_confirmation'=>'Anterior!12345'])
            ->assertSessionHasErrors('password');
        $this->post(route('password.change.store'),['current_password'=>'Temporaria!12345','password'=>'Definitiva!87654','password_confirmation'=>'Definitiva!87654'])
            ->assertRedirect(route('login'));
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertSame(2,$user->passwordHistories()->count());
    }
}
