<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan, DB, Hash};
use Tests\TestCase;

final class ForcedPasswordChangeTest extends TestCase
{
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
    }

    private function user(bool $forced=true, bool $expired=false): User
    {
        $user = User::create([
            'name'=>'Profissional de teste', 'email'=>'senha@example.test',
            'password'=>'Temporaria!4567', 'active'=>true,
        ]);
        $user->forceFill([
            'must_change_password'=>$forced,
            'temporary_password_expires_at'=>$forced ? ($expired ? now()->subMinute() : now()->addHour()) : null,
        ])->save();
        return $user;
    }

    private function login(User $user): void
    {
        $this->post(route('login.store'), ['email'=>$user->email,'password'=>'Temporaria!4567'])
            ->assertRedirect(route('password.change'));
    }

    public function test_forced_change_uses_login_layout_two_fields_and_requires_new_login(): void
    {
        $user = $this->user();
        $this->get(route('login'))->assertOk()->assertSee('Informação clínica segura');
        $this->login($user);
        $this->get('/dashboard')->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk()->assertSee('Informação clínica segura')
            ->assertSee('name="password"', false)->assertSee('name="password_confirmation"', false)
            ->assertDontSee('name="current_password"', false);
        $this->post(route('password.change.store'),[
            'password'=>'Definitiva!98765','password_confirmation'=>'Definitiva!98765',
        ])->assertRedirect(route('login'))->assertSessionHas('success','Senha alterada. Entre com a nova senha.');
        $this->assertGuest();
        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNull($user->temporary_password_expires_at);
        $this->assertNotNull($user->password_changed_at);
        $this->assertTrue(Hash::check('Definitiva!98765',$user->password));
        $this->assertSame(1,$user->passwordHistories()->count());
        $this->get(route('login'))->assertOk()->assertSee('Senha alterada. Entre com a nova senha.');
        $this->from(route('login'))->post(route('login.store'),['email'=>$user->email,'password'=>'Temporaria!4567'])
            ->assertSessionHasErrors(['email'=>'E-mail ou senha inválidos.']);
        $this->assertGuest();
        $this->post(route('login.store'),['email'=>$user->email,'password'=>'Definitiva!98765'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_forced_change_rejects_invalid_confirmation_temporary_pattern_and_password_reuse_in_portuguese(): void
    {
        $user=$this->user();$this->login($user);
        $user->passwordHistories()->create(['password_hash'=>Hash::make('Anterior!123456'),'created_at'=>now()]);
        $cases=[
            ['curta','curta','A nova senha deve ter pelo menos 8 caracteres.'],
            ['Definitiva!98765','Diferente!98765','A confirmação da nova senha não corresponde.'],
            ['Vitallis@98765','Vitallis@98765','Não utilize o padrão de senha temporária como senha definitiva.'],
            ['Temporaria!4567','Temporaria!4567','Esta senha já foi utilizada. Escolha uma nova senha.'],
            ['Anterior!123456','Anterior!123456','Esta senha já foi utilizada. Escolha uma nova senha.'],
        ];
        foreach($cases as [$password,$confirmation,$message]){
            $this->from(route('password.change'))->post(route('password.change.store'),[
                'password'=>$password,'password_confirmation'=>$confirmation,
            ])->assertRedirect(route('password.change'))->assertSessionHasErrors(['password'=>$message]);
        }
        $this->assertTrue($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('Temporaria!4567',$user->fresh()->password));
        $this->assertSame(1,$user->passwordHistories()->count());
    }

    public function test_forced_password_accepts_eight_characters_and_hides_history_rule(): void
    {
        $user = $this->user();
        $this->login($user);
        $this->get(route('password.change'))->assertOk()
            ->assertSee('A nova senha deve conter, no mínimo, 8 caracteres.')
            ->assertDontSee('cinco anteriores')
            ->assertSee('minlength="8"', false);
        $this->from(route('password.change'))->post(route('password.change.store'),[
            'password'=>'Abc1234','password_confirmation'=>'Abc1234',
        ])->assertSessionHasErrors(['password'=>'A nova senha deve ter pelo menos 8 caracteres.']);
        $this->post(route('password.change.store'),[
            'password'=>'Abcd1234','password_confirmation'=>'Abcd1234',
        ])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertTrue(Hash::check('Abcd1234',$user->fresh()->password));
        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_regular_change_still_requires_current_password(): void
    {
        $user=$this->user(false);
        $this->actingAs($user)->withSession(['vitallis_password_fingerprint'=>UserPasswordService::fingerprint($user)]);
        $this->get(route('password.change'))->assertOk()->assertSee('name="current_password"',false);
        $this->from(route('password.change'))->post(route('password.change.store'),[
            'password'=>'Definitiva!98765','password_confirmation'=>'Definitiva!98765',
        ])->assertSessionHasErrors(['current_password'=>'Informe sua senha atual.']);
        $this->from(route('password.change'))->post(route('password.change.store'),[
            'current_password'=>'Incorreta!12345','password'=>'Definitiva!98765','password_confirmation'=>'Definitiva!98765',
        ])->assertSessionHasErrors(['current_password'=>'Senha atual incorreta.']);
        $this->from(route('password.change'))->post(route('password.change.store'),[
            'current_password'=>'Temporaria!4567','password'=>'Abcd1234','password_confirmation'=>'Abcd1234',
        ])->assertSessionHasErrors(['password'=>'A nova senha deve ter pelo menos 12 caracteres.']);
        $this->assertTrue(Hash::check('Temporaria!4567',$user->fresh()->password));
    }

    public function test_expired_temporary_password_cannot_login_or_change_password(): void
    {
        $user=$this->user(true,true);
        $this->from(route('login'))->post(route('login.store'),['email'=>$user->email,'password'=>'Temporaria!4567'])
            ->assertSessionHasErrors(['email'=>'Senha temporária expirada. Solicite uma nova.']);
        $this->assertGuest();
        $this->actingAs($user)->withSession(['vitallis_password_fingerprint'=>UserPasswordService::fingerprint($user)]);
        $this->post(route('password.change.store'),[
            'password'=>'Definitiva!98765','password_confirmation'=>'Definitiva!98765',
        ])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_stale_session_and_unauthenticated_request_cannot_change_credentials(): void
    {
        $user=$this->user();
        $payload=['password'=>'Definitiva!98765','password_confirmation'=>'Definitiva!98765'];
        $this->post(route('password.change.store'),$payload)->assertRedirect(route('login'));
        $this->actingAs($user)->withSession(['vitallis_password_fingerprint'=>str_repeat('0',64)]);
        $this->post(route('password.change.store'),$payload)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertTrue(Hash::check('Temporaria!4567',$user->fresh()->password));
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_login_validation_messages_are_portuguese(): void
    {
        $this->from(route('login'))->post(route('login.store'),['email'=>'invalido'])
            ->assertSessionHasErrors(['email'=>'Informe um e-mail válido.','password'=>'Informe sua senha.']);
    }
}
