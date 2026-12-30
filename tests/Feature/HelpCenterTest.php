<?php

namespace Tests\Feature;

use App\Models\{Network, Permission, Role, Unit, User};
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan, DB, File};
use App\Services\{HelpCenter,HelpVideoPublisher};
use Tests\TestCase;

final class HelpCenterTest extends TestCase
{
    private string $tmp;
    private string $root;
    private User $person;
    private User $admin;
    private Role $reader;
    private Role $editor;
    private Role $adminRole;
    private Unit $a;
    private Unit $b;
    private Permission $view;
    private Permission $create;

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
        $this->assertSame(0, Artisan::call('migrate', ['--force'=>true]));
        $this->withoutVite();
        $this->tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'vitallis-help-test-'.bin2hex(random_bytes(12));
        $this->root = $this->tmp.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'help-center';
        mkdir($this->root, 0700, true);


        $n = Network::create(['name'=>'Rede de teste A','active'=>true]);
        $other = Network::create(['name'=>'Rede de teste B','active'=>true]);
        $this->a = Unit::create(['network_id'=>$n->id,'name'=>'Unidade A','active'=>true]);
        $this->b = Unit::create(['network_id'=>$other->id,'name'=>'Unidade B','active'=>true]);
        $this->reader = Role::create(['slug'=>'qa-reader','name'=>'Consulta QA','active'=>true,'scope_type'=>'global']);
        $this->editor = Role::create(['slug'=>'qa-editor','name'=>'Edição QA','active'=>true,'scope_type'=>'global']);
        $this->adminRole = Role::create(['slug'=>'vitallis-admin','name'=>'Admin QA','active'=>true,'scope_type'=>'global']);
        $this->view = Permission::create(['slug'=>'patients.view','name'=>'Consultar pacientes']);
        $this->create = Permission::create(['slug'=>'patients.create','name'=>'Cadastrar pacientes']);
        $this->reader->permissions()->attach($this->view->id);
        $this->editor->permissions()->attach([$this->view->id,$this->create->id]);
        $this->person = User::create(['name'=>'QA','email'=>'help-user@example.test','password'=>'Definitiva!12345','active'=>true]);
        foreach ([$this->reader,$this->editor] as $role) {
            foreach ([$this->a,$this->b] as $unit) {
                $this->person->roles()->attach($role->id,['network_id'=>$unit->network_id,'unit_id'=>$unit->id,'active'=>true]);
            }
        }
        $this->admin = User::create(['name'=>'Admin','email'=>'help-admin@example.test','password'=>'Definitiva!12345','active'=>true]);
        $this->admin->roles()->attach($this->adminRole->id,['active'=>true]);
    }

    protected function tearDown(): void
    {
        if (isset($this->tmp)) {
            File::deleteDirectory($this->tmp);
        }
        parent::tearDown();
    }

    private function login(Role $role, ?Unit $unit = null): void
    {
        $user = $unit ? $this->person : $this->admin;
        $this->actingAs($user)->withSession([
            'work.key'=>implode('/', [$role->id,$unit?->network_id ?? 0,$unit?->id ?? 0,0]),
            'vitallis_password_fingerprint'=>UserPasswordService::fingerprint($user),
        ]);
    }

    private function item(string $id, array $permissions, array $more = []): array
    {
        return array_merge([
            'id'=>$id,'title'=>'Aula '.$id,'description'=>'Demonstração '.$id,'category'=>'Assistencial',
            'approved'=>true,'scope'=>'any','permissions'=>$permissions,'order'=>10,
        ], $more);
    }

    private function catalog(array $items): void
    {
        DB::table('help_lessons')->delete();
        foreach ($items as $item) {
            $version=(int)DB::table('help_lessons')->where('slug',$item['id'])->max('version')+1;
            $id=DB::table('help_lessons')->insertGetId([
                'slug'=>$item['id'],'version'=>$version,'title'=>$item['title'],'description'=>$item['description'],
                'category'=>$item['category'],'scope'=>$item['scope'],'permissions'=>json_encode($item['permissions']),
                'approved'=>$item['approved'],'published'=>true,'approved_at'=>now(),
                'mime'=>$item['mime']??'video/webm','byte_length'=>10,'duration_ms'=>1000,'chunk_count'=>1,
                'sha256'=>hash('sha256','0123456789'),'sort_order'=>$item['order'],
            ]);
            if (!($item['missing']??false)) DB::table('help_video_chunks')->insert(['lesson_id'=>$id,'chunk_index'=>0,'payload'=>'0123456789']);
        }
    }

    private function url(string $id, int $version=1): string
    {
        return route('help-center.video',['lesson'=>$id,'version'=>$version]);
    }

    public function test_guest_cannot_list_or_play(): void
    {
        $this->catalog([$this->item('consultar',['patients.view'])]);
        $this->get(route('help-center.index'))->assertRedirect(route('login'));
        $this->get($this->url('consultar'))->assertRedirect(route('login'));
    }

    public function test_empty_center_and_menu_are_available_without_extra_permissions(): void
    {
        $this->reader->permissions()->detach();
        $this->login($this->reader,$this->a);
        $response = $this->get(route('help-center.index'))->assertOk()->assertSee('Nenhuma videoaula disponível')
            ->assertSee('Central de Ajuda')->assertDontSee('Assistir aula');
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'data-help-fixed'));
        $this->assertMatchesRegularExpression('~</nav>\s*<div[^>]*data-help-footer[^>]*>\s*<a[^>]*data-help-fixed~s', $html);
        $this->get($this->url('missing'))->assertNotFound();
    }

    public function test_active_role_not_union_and_all_permissions_are_required(): void
    {
        $this->catalog([
            $this->item('consultar',['patients.view']),
            $this->item('cadastrar',['patients.create']),
            $this->item('completa',['patients.view','patients.create']),
        ]);
        $this->login($this->reader,$this->a);
        $this->get(route('help-center.index'))->assertOk()->assertSee('Aula consultar')->assertDontSee('Aula cadastrar')->assertDontSee('Aula completa');
        $this->get($this->url('cadastrar'))->assertNotFound();
        $this->get($this->url('completa'))->assertNotFound();
        $this->login($this->editor,$this->a);
        $this->get(route('help-center.index'))->assertOk()->assertSee('Aula cadastrar')->assertSee('Aula completa');
        $this->get($this->url('completa'))->assertOk();
    }

    public function test_unit_and_individual_overrides_are_rechecked_on_video_requests(): void
    {
        $this->catalog([$this->item('cadastrar',['patients.create'])]);
        DB::table('unit_permission_overrides')->insert([
            'unit_id'=>$this->a->id,'role_id'=>$this->editor->id,'permission_id'=>$this->create->id,'allowed'=>false,
        ]);
        $this->login($this->editor,$this->a);
        $this->get(route('help-center.index'))->assertOk()->assertDontSee('Aula cadastrar');
        $this->get($this->url('cadastrar').'&unit_id='.$this->b->id)->assertNotFound();
        $this->login($this->editor,$this->b);
        $this->get($this->url('cadastrar'))->assertOk();
        DB::table('user_permission_overrides')->insert([
            'unit_id'=>$this->b->id,'user_id'=>$this->person->id,'permission_id'=>$this->create->id,'allowed'=>false,
        ]);
        $this->get($this->url('cadastrar'), ['Range'=>'bytes=0-3'])->assertNotFound();
        $this->get(route('help-center.index'))->assertOk()->assertDontSee('Aula cadastrar');
    }

    public function test_global_role_scope_and_unknown_or_unapproved_lessons(): void
    {
        $this->catalog([
            $this->item('global',['patients.view'],['scope'=>'global']),
            $this->item('unidade',['patients.view'],['scope'=>'unit']),
            $this->item('desconhecido',['nao.existe']),
            $this->item('pendente',['patients.view'],['approved'=>false]),
            $this->item('sem-permissao',[]),
            $this->item('externo',['patients.view'],['mime'=>'application/octet-stream']),
        ]);
        $this->login($this->adminRole);
        $this->get(route('help-center.index'))->assertOk()->assertSee('Aula global')->assertDontSee('Aula unidade')
            ->assertDontSee('Aula desconhecido')->assertDontSee('Aula pendente')->assertDontSee('Aula sem-permissao')->assertDontSee('Aula externo');
        foreach (['unidade','desconhecido','pendente','sem-permissao','externo'] as $id) {
            $this->get($this->url($id))->assertNotFound();
        }
        $this->login($this->reader,$this->a);
        $this->get(route('help-center.index'))->assertOk()->assertSee('Aula unidade')->assertDontSee('Aula global');
        $this->get($this->url('global'))->assertNotFound();
    }

    public function test_filter_and_pagination_only_include_visible_items(): void
    {
        $items = [];
        for ($i=1; $i<=7; $i++) {
            $items[] = $this->item('consulta-'.$i,['patients.view'],['order'=>$i]);
        }
        $items[] = $this->item('restrito',['patients.create'],['category'=>'Administração']);
        $this->catalog($items);
        $this->login($this->reader,$this->a);
        $r = $this->get(route('help-center.index'))->assertOk()->assertDontSee('Aula restrito');
        $this->assertSame(7,$r->viewData('lessons')->total());
        $this->assertSame(5,$r->viewData('lessons')->count());
        $this->assertSame(['Assistencial'],$r->viewData('categories')->all());
        $this->get(route('help-center.index',['page'=>2]))->assertOk()->assertSee('Aula consulta-7')->assertDontSee('Aula consulta-1');
        $this->get(route('help-center.index',['search'=>'consulta-7','category'=>'Assistencial']))->assertOk()
            ->assertSee('Aula consulta-7')->assertDontSee('Aula consulta-1');
        $this->get(route('help-center.index',['search'=>'restrito']))->assertOk()->assertSee('Nenhuma aula encontrada');
    }

    public function test_private_stream_supports_range_and_no_store(): void
    {
        $this->catalog([$this->item('consultar',['patients.view'])]);
        $this->login($this->reader,$this->a);
        $response = $this->get($this->url('consultar'),['Range'=>'bytes=0-3']);
        $response->assertStatus(206)->assertHeader('Content-Type','video/webm')->assertHeader('Content-Range','bytes 0-3/10');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $response->assertHeader('X-Content-Type-Options','nosniff');
        $this->get(route('help-center.index'))->assertOk()->assertDontSee($this->root);
        $this->assertContains($this->get('/storage/help-center/consultar.webm')->status(), [403,404]);
        $this->assertSame('0123',$response->streamedContent());
        $this->get($this->url('consultar'),['Range'=>'bytes=99-100'])->assertStatus(416);
        $this->get($this->url('consultar'),['Range'=>'bytes=-3'])->assertStatus(206)->assertHeader('Content-Range','bytes 7-9/10');
        $this->get($this->url('consultar',2))->assertNotFound();
    }

    public function test_missing_duplicate_and_invalid_metadata_fail_closed(): void
    {
        $item = $this->item('duplicada',['patients.view']);
        $missing = $this->item('ausente',['patients.view'],['missing'=>true]);
        $this->catalog([$item,$item,$missing]);
        $this->login($this->reader,$this->a);
        $this->get(route('help-center.index'))->assertOk()->assertDontSee('Aula duplicada');
        $this->get($this->url('duplicada'))->assertNotFound();
        $this->get($this->url('ausente'))->assertNotFound();
        DB::table('help_lessons')->where('slug','ausente')->update(['permissions'=>'{invalid']);
        $this->get(route('help-center.index'))->assertOk()->assertSee('Nenhuma videoaula disponível');
    }

    public function test_publisher_binary_chunks_and_versioned_range(): void
    {
        $bytes="\x1a\x45\xdf\xa3".str_repeat("a",HelpCenter::CHUNK-4)."0123456789";
        $manifest=$this->root.DIRECTORY_SEPARATOR.'catalog.json';
        $file=$this->root.DIRECTORY_SEPARATOR.'publicar.webm';
        file_put_contents($file,$bytes);
        $item=$this->item('publicar',['patients.view'],[
            'duration_ms'=>1000,'file'=>'publicar.webm','sha256'=>hash('sha256',$bytes),
        ]);
        file_put_contents($manifest,json_encode([$item],JSON_THROW_ON_ERROR));
        $publisher=app(HelpVideoPublisher::class);
        $this->assertSame(['publicar v1'],$publisher->publish($manifest));
        $this->assertDatabaseCount('help_video_chunks',2);
        $this->login($this->reader,$this->a);
        $start=HelpCenter::CHUNK-2;$end=HelpCenter::CHUNK+3;
        $r=$this->get($this->url('publicar'),['Range'=>"bytes=$start-$end"])->assertStatus(206);
        $this->assertSame('aa0123',$r->streamedContent());
        $this->assertSame(['publicar v2'],$publisher->publish($manifest));
        $this->get($this->url('publicar'))->assertNotFound();
        $this->get($this->url('publicar',2),['Range'=>'bytes=0-3'])->assertStatus(206);
        $this->assertDatabaseCount('help_lessons',2);
        $this->assertDatabaseHas('help_lessons',['slug'=>'publicar','version'=>1,'published'=>false]);
    }

    public function test_failed_publication_rolls_back_every_chunk_and_version(): void
    {
        $manifest=$this->root.DIRECTORY_SEPARATOR.'catalog.json';
        $bytes="\x1a\x45\xdf\xa3".'teste';
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'bom.webm',$bytes);
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'ruim.webm',$bytes);
        $good=$this->item('bom',['patients.view'],['duration_ms'=>1000,'file'=>'bom.webm','sha256'=>hash('sha256',$bytes)]);
        $bad=$this->item('ruim',['patients.view'],['duration_ms'=>1000,'file'=>'ruim.webm','sha256'=>str_repeat('0',64)]);
        file_put_contents($manifest,json_encode([$good,$bad],JSON_THROW_ON_ERROR));
        try {
            app(HelpVideoPublisher::class)->publish($manifest);
            $this->fail('Publicação inválida foi aceita.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Hash',$e->getMessage());
        }
        $this->assertDatabaseCount('help_lessons',0);
        $this->assertDatabaseCount('help_video_chunks',0);
    }

    public function test_revoked_context_cannot_continue_playing(): void
    {
        $this->catalog([$this->item('consultar',['patients.view'])]);
        $this->login($this->reader,$this->a);
        $this->get($this->url('consultar'))->assertOk();
        DB::table('role_user')->where('user_id',$this->person->id)->where('role_id',$this->reader->id)
            ->where('unit_id',$this->a->id)->update(['active'=>false]);
        $this->getJson($this->url('consultar'))->assertForbidden();
    }
}
