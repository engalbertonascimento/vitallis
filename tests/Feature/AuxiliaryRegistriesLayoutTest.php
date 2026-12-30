<?php

namespace Tests\Feature;

use App\Models\{Network, Role, ServiceLocation, Specialty, Unit, User};
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;

final class AuxiliaryRegistriesLayoutTest extends TestCase
{
    private User $admin;
    private Role $adminRole;
    private Network $networkA;
    private Network $networkB;
    private Unit $a;
    private Unit $b;
    private array $scope;

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('SQLite :memory: obrigatório. Teste bloqueado.');
        }
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Banco de teste inválido.');
        }
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        $this->adminRole = Role::create(['name'=>'Administrador', 'slug'=>'vitallis-admin', 'active'=>true, 'scope_type'=>'global']);
        $this->admin = User::create(['name'=>'Admin teste', 'email'=>'aux-admin@example.test', 'password'=>'Definitiva!12345', 'active'=>true]);
        $this->admin->roles()->attach($this->adminRole->id, ['active'=>true]);
        $this->networkA = Network::create(['name'=>'Rede A', 'active'=>true]);
        $this->networkB = Network::create(['name'=>'Rede B', 'active'=>true]);
        $this->a = Unit::create(['name'=>'Unidade A', 'network_id'=>$this->networkA->id, 'active'=>true]);
        $this->b = Unit::create(['name'=>'Unidade B', 'network_id'=>$this->networkB->id, 'active'=>true]);
        $this->scope = ['network_id'=>$this->networkA->id, 'unit_id'=>$this->a->id];
        $this->login($this->admin, $this->adminRole->id.'/0/0/0');
    }

    private function login(User $user, string $key): void
    {
        $this->actingAs($user)->withSession([
            'work.key'=>$key,
            'vitallis_password_fingerprint'=>UserPasswordService::fingerprint($user)
        ]);
    }

    private function location(Unit $unit, string $name, array $fields = []): ServiceLocation
    {
        return ServiceLocation::create($fields + ['unit_id'=>$unit->id,'name'=>$name,'type'=>'room','active'=>true]);
    }

    private function locRoute(string $action, ?ServiceLocation $location = null, ?array $scope = null): string
    {
        return route('service-locations.'.$action, ($location ? ['serviceLocation'=>$location] : []) + ($scope ?? $this->scope));
    }

    public function test_global_selection_is_explicit_and_does_not_change_work_context(): void
    {
        $this->location($this->a, 'Local exclusivo A');
        $this->location($this->b, 'Local exclusivo B');
        DB::table('user_contexts')->insert(['user_id'=>$this->admin->id,'network_id'=>$this->b->network_id,'unit_id'=>$this->b->id]);
        $r = $this->get(route('service-locations.index'))->assertOk()
            ->assertSee('Selecione uma rede e uma unidade')->assertDontSee('Local exclusivo B');
        $this->assertNull($r->viewData('unit'));
        $this->assertCount(0, $r->viewData('locations'));
        $this->get(route('service-locations.index', ['network_id'=>$this->networkA->id]))
            ->assertOk()->assertViewHas('units', fn ($units)=>$units->pluck('id')->all() === [$this->a->id]);
        $this->get($this->locRoute('index'))->assertOk()->assertSee('Local exclusivo A')->assertDontSee('Local exclusivo B')
            ->assertSessionHas('work.key', $this->adminRole->id.'/0/0/0');
        $this->assertNull(session('active_unit_id'));
        $this->assertDatabaseHas('user_contexts', ['user_id'=>$this->admin->id,'unit_id'=>$this->b->id]);
    }

    public function test_global_selector_submits_on_change_and_resets_old_scope(): void
    {
        $this->location($this->a, 'Local anterior QA');
        $this->location($this->b, 'Local novo QA');

        $selected = $this->get($this->locRoute('index'))
            ->assertOk()->assertSee('Local anterior QA')->assertSee('Novo local');
        $html = $selected->getContent();
        $this->assertStringContainsString('id="network_id" name="network_id" class="aux-select" onchange="this.form.requestSubmit()"', $html);
        $this->assertMatchesRegularExpression('/id="unit_id"[^>]*onchange="this\.form\.requestSubmit\(\)"/', $html);

        // Trocar a rede envia somente a rede: sem reutilizar a unidade anterior.
        $networkOnly = $this->get(route('service-locations.index', ['network_id'=>$this->networkB->id]))
            ->assertOk()->assertDontSee('Local anterior QA')->assertDontSee('Local novo QA')->assertDontSee('Novo local');
        $this->assertNull($networkOnly->viewData('unit'));
        $this->assertSame([$this->b->id], $networkOnly->viewData('units')->pluck('id')->all());

        $scopeB = ['network_id'=>$this->networkB->id,'unit_id'=>$this->b->id];
        $this->get($this->locRoute('index',null,$scopeB))
            ->assertOk()->assertSee('Local novo QA')->assertDontSee('Local anterior QA')->assertSee('Novo local');
        $this->get(route('service-locations.index', ['network_id'=>$this->networkB->id,'unit_id'=>'']))
            ->assertOk()->assertDontSee('Local novo QA')->assertDontSee('Novo local');
        $this->get(route('service-locations.index', ['network_id'=>'']))
            ->assertOk()->assertDontSee('Novo local');
        $this->assertNull(session('active_unit_id'));
    }

    public function test_both_registries_link_back_to_the_parent_menu(): void
    {
        $link = 'href="'.route('registries.index').'"';
        $this->get(route('specialties.index'))->assertOk()->assertSee('Voltar para demais cadastros')->assertSee($link,false);
        $this->get(route('service-locations.index'))->assertOk()->assertSee('Voltar para demais cadastros')->assertSee($link,false);
        $this->get($this->locRoute('index'))->assertOk()->assertSee('Voltar para demais cadastros')->assertSee($link,false);
        $this->get(route('registries.index'))->assertOk();
    }

    public function test_global_blocks_missing_wrong_inactive_and_deleted_scope(): void
    {
        $bad = ['network_id'=>$this->networkA->id,'unit_id'=>$this->b->id];
        $this->get(route('service-locations.create'))->assertForbidden();
        $this->post(route('service-locations.store'), ['name'=>'Sem contexto','type'=>'room'])->assertForbidden();
        $this->get($this->locRoute('index',null,$bad))->assertForbidden();
        $this->post($this->locRoute('store',null,$bad), ['name'=>'Inválido','type'=>'room'])->assertForbidden();
        $this->get(route('service-locations.index', ['unit_id'=>$this->a->id]))->assertForbidden();
        $this->a->update(['active'=>false]);
        $this->get($this->locRoute('index'))->assertForbidden();
        $this->a->update(['active'=>true]);
        $this->networkA->update(['active'=>false]);
        $this->get($this->locRoute('index'))->assertForbidden();
        $this->networkA->update(['active'=>true]);
        $this->a->delete();
        $this->get($this->locRoute('index'))->assertForbidden();
        $this->assertDatabaseCount('service_locations',0);
    }

    public function test_location_crud_preserves_scope_and_hierarchy(): void
    {
        $parent = $this->location($this->a,'Bloco A',['type'=>'block','code'=>'BL-A']);
        $foreign = $this->location($this->b,'Outra rede',['code'=>'SALA']);
        $this->get($this->locRoute('create'))->assertOk()->assertSee('Bloco A')->assertDontSee('Outra rede');
        $payload = ['name'=>'Sala 01','type'=>'room','code'=>'sala','parent_id'=>$parent->id,'description'=>'Observação'];
        $this->post($this->locRoute('store'), $payload)->assertRedirect($this->locRoute('index'));
        $child = ServiceLocation::where('name','Sala 01')->firstOrFail();
        $this->assertSame($this->a->id,$child->unit_id);
        $this->assertSame('SALA',$child->code);
        $this->get($this->locRoute('edit',$child))->assertOk()->assertSee('Sala 01')->assertSee('Salvar alterações');
        $this->get($this->locRoute('edit',$foreign))->assertForbidden();
        $this->put($this->locRoute('update',$foreign),$payload)->assertForbidden();
        $this->patch($this->locRoute('toggle-status',$foreign))->assertForbidden();
        $this->postJson($this->locRoute('store'),array_merge($payload,['parent_id'=>$foreign->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->postJson($this->locRoute('store'),$payload)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->putJson($this->locRoute('update',$parent),['name'=>'Bloco A','type'=>'block','parent_id'=>$child->id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->putJson($this->locRoute('update',$child),array_merge($payload,['parent_id'=>$child->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->put($this->locRoute('update',$child),array_merge($payload,['name'=>'Sala atualizada']))
            ->assertRedirect($this->locRoute('index'));
        $this->patch($this->locRoute('toggle-status',$parent))->assertSessionHasErrors('location');
        $this->assertTrue($parent->fresh()->active);
        $this->patch($this->locRoute('toggle-status',$child))->assertRedirect($this->locRoute('index'));
        $this->assertFalse($child->fresh()->active);
        $this->patch($this->locRoute('toggle-status',$child))->assertRedirect($this->locRoute('index'));
        $this->assertTrue($child->fresh()->active);
        $this->assertSame('Sala atualizada',$child->fresh()->name);
        $this->assertTrue($foreign->fresh()->active);
    }

    public function test_location_pagination_search_and_type_filter(): void
    {
        for ($i=1;$i<=7;$i++) $this->location($this->a,'Sala '.$i,['code'=>'S'.$i]);
        $this->location($this->a,'Bloco QA',['type'=>'block']);
        $this->location($this->b,'Sala fora da unidade');
        $list = $this->get($this->locRoute('index'))->assertOk()->viewData('locations');
        $this->assertSame(5,$list->perPage());
        $this->assertCount(5,$list);
        $this->assertSame(8,$list->total());
        $this->assertStringContainsString('unit_id=',$list->nextPageUrl());
        $page2 = $this->get($this->locRoute('index',null,$this->scope+['page'=>2]))->assertOk()->viewData('locations');
        $this->assertCount(3,$page2);
        $this->get($this->locRoute('index',null,$this->scope+['search'=>'S7','type'=>'room']))->assertOk()->assertSee('Sala 7')->assertDontSee('Bloco QA');
    }

    public function test_specialty_crud_validation_search_and_pagination(): void
    {
        $this->get(route('specialties.create'))->assertOk()->assertSee('Cadastrar especialidade');
        $this->postJson(route('specialties.store'),[])->assertUnprocessable()->assertJsonValidationErrors('name');
        $data=['name'=>'Cardiologia QA','code'=>'CARD','description'=>'Catálogo QA'];
        $this->post(route('specialties.store'),$data)->assertRedirect(route('specialties.index'));
        $specialty=Specialty::where('code','CARD')->firstOrFail();
        $this->postJson(route('specialties.store'),$data)->assertUnprocessable()->assertJsonValidationErrors(['name','code']);
        $this->postJson(route('specialties.store'),['name'=>'Outra especialidade','code'=>'card'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->get(route('specialties.edit',$specialty))->assertOk()->assertSee('Cardiologia QA');
        $this->put(route('specialties.update',$specialty),array_merge($data,['name'=>'Cardiologia revisada']))->assertRedirect(route('specialties.index'));
        $this->patch(route('specialties.toggle-status',$specialty))->assertRedirect(route('specialties.index'));
        $this->assertFalse($specialty->fresh()->active);
        $this->patch(route('specialties.toggle-status',$specialty))->assertRedirect(route('specialties.index'));
        $this->assertTrue($specialty->fresh()->active);
        for($i=1;$i<=6;$i++) Specialty::create(['name'=>'Especialidade '.$i,'active'=>true]);
        $p=$this->get(route('specialties.index'))->assertOk()->viewData('specialties');
        $this->assertCount(5,$p);
        $this->assertSame(7,$p->total());
        $this->assertCount(2,$this->get(route('specialties.index',['page'=>2]))->assertOk()->viewData('specialties'));
        $this->get(route('specialties.index',['search'=>'CARD']))->assertOk()->assertSee('Cardiologia revisada')->assertDontSee('Especialidade 1');
    }

    public function test_local_read_only_and_manager_cannot_switch_unit_through_query(): void
    {
        $local=$this->location($this->a,'Local visível');
        $foreign=$this->location($this->b,'Local escondido');
        $role=Role::create(['name'=>'Leitor QA','slug'=>'aux-reader','active'=>true,'scope_type'=>'global']);
        $reader=User::create(['name'=>'Leitor QA','email'=>'aux-reader@example.test','password'=>'Definitiva!12345','active'=>true]);
        $reader->roles()->attach($role->id,['active'=>true,'network_id'=>$this->a->network_id,'unit_id'=>$this->a->id]);
        foreach(['service_locations.view','specialties.view'] as $slug) {
            $role->permissions()->attach(DB::table('permissions')->insertGetId(['name'=>$slug,'slug'=>$slug]));
        }
        $this->login($reader,$role->id.'/'.$this->a->network_id.'/'.$this->a->id.'/0');
        $this->get(route('service-locations.index'))->assertOk()->assertSee('Local visível')->assertDontSee('Local escondido')->assertDontSee('Novo local');
        $this->get(route('specialties.index'))->assertOk()->assertDontSee('Nova especialidade');
        $this->get(route('service-locations.create'))->assertForbidden();
        $this->post(route('service-locations.store'),['name'=>'X','type'=>'room'])->assertForbidden();
        $this->get(route('specialties.create'))->assertForbidden();
        $this->patch(route('service-locations.toggle-status',$local))->assertForbidden();
        $role->permissions()->attach(DB::table('permissions')->insertGetId(['name'=>'Gerenciar locais','slug'=>'service_locations.manage']));
        $this->get(route('service-locations.create'))->assertOk();
        $this->get(route('service-locations.edit',$local))->assertOk();
        $this->get(route('service-locations.edit',$foreign))->assertForbidden();
        $foreignScope=['network_id'=>$this->b->network_id,'unit_id'=>$this->b->id];
        $this->get($this->locRoute('index',null,$foreignScope))->assertForbidden();
        $this->post($this->locRoute('store',null,$foreignScope),['name'=>'X','type'=>'room'])->assertForbidden();
        $this->put(route('service-locations.update',$foreign),['name'=>'X','type'=>'room'])->assertForbidden();
        $this->patch(route('service-locations.toggle-status',$foreign))->assertForbidden();
        $this->assertTrue($foreign->fresh()->active);
    }
    public function test_global_account_in_local_role_does_not_inherit_global_selector(): void
    {
        $role=Role::create(['name'=>'Função local QA','slug'=>'aux-local','active'=>true,'scope_type'=>'global']);
        $this->admin->roles()->attach($role->id,['active'=>true,'network_id'=>$this->a->network_id,'unit_id'=>$this->a->id]);
        $this->login($this->admin,$role->id.'/'.$this->a->network_id.'/'.$this->a->id.'/0');
        $this->get(route('service-locations.index'))->assertForbidden();
        $this->get(route('specialties.index'))->assertForbidden();
        $role->permissions()->attach(DB::table('permissions')->insertGetId(['name'=>'Ver locais','slug'=>'service_locations.view']));
        $this->get(route('service-locations.index'))->assertOk()->assertDontSee('Contexto administrativo');
        $this->get($this->locRoute('index',null,['network_id'=>$this->b->network_id,'unit_id'=>$this->b->id]))->assertForbidden();
        $this->get(route('service-locations.create'))->assertForbidden();
    }

}
