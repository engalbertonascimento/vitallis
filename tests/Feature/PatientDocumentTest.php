<?php
namespace Tests\Feature;

use App\Models\{Patient,User};
use App\Services\{PatientDocumentAccess,PatientDocumentService};
use Illuminate\Support\Facades\{DB,Storage,Route};
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class PatientDocumentTest extends TestCase
{
    private Patient $patient;
    private User $actor;
    private PatientDocumentAccess $access;
    private PatientDocumentService $service;
    private $disk;

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('Testes exigem SQLite :memory: isolado.');
        }
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Base incorreta.');
        foreach (['patients','networks','units','users','roles'] as $table) {
            DB::statement("CREATE TABLE $table (id INTEGER PRIMARY KEY)");
            DB::table($table)->insert([['id'=>1],['id'=>2]]);
        }
        DB::statement('CREATE TABLE permissions (id INTEGER PRIMARY KEY, slug TEXT)');
        foreach (['permission_role','user_permission_overrides','unit_permission_overrides'] as $t)
            DB::statement("CREATE TABLE $t (permission_id INTEGER)");
        foreach (['140000_create_patient_documents_table','140100_create_patient_document_events_table','140200_simplify_patient_documents'] as $m)
            (require database_path('migrations/2026_12_24_'.$m.'.php'))->up();
        $this->disk = Storage::fake('vt_docs_test');
        $this->actor = new User();
        $this->actor->id = 1;
        $this->patient = new Patient();
        $this->patient->id = 1;
        $this->access = new class extends PatientDocumentAccess {
            public int $network = 1;
            public int $unit = 1;
            public array $permissions = ['clinical.create','clinical.view'];
            public function context(Patient $patient, User $actor): object {
                return (object)['network_id'=>$this->network,'unit_id'=>$this->unit,'role_id'=>1,'user_id'=>1];
            }
            public function allows(User $actor,string $type,string $action): bool {
                return in_array("$type.$action",$this->permissions,true);
            }
        };
        $this->service = new class($this->access) extends PatientDocumentService {
            protected function disk() { return Storage::disk('vt_docs_test'); }
        };
    }

    protected function tearDown(): void
    {
        try {
            if ($this->disk) $this->disk->deleteDirectory('patient-documents');
        } finally { parent::tearDown(); }
    }

    private function upload(?UploadedFile $file=null): void
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $this->service->attach($this->patient,$this->actor,
            ['classification'=>'clinical','title'=>'Teste','category'=>'Outro'],
            $file ?? UploadedFile::fake()->createWithContent('teste.png',$bytes));
    }

    public function test_routes_and_permissions(): void
    {
        foreach (['index','store','show'] as $action) {
            $route = Route::getRoutes()->getByName('patients.documents.'.$action);
            $this->assertNotNull($route);
            $this->assertContains('auth',$route->middleware());
        }
        $this->assertCount(4,\Database\Seeders\PatientDocumentPermissionSeeder::definitions());
        $this->assertFalse(DB::connection()->getSchemaBuilder()->hasColumn('patient_documents','source'));
    }

    public function test_attach_history_preview_and_audit(): void
    {
        $this->upload();
        $doc = DB::table('patient_documents')->first();
        $this->disk->assertExists($doc->file_path);
        $history = $this->service->history($this->patient,$this->actor);
        $this->assertCount(1,$history);
        $this->assertFalse(property_exists($history->items()[0],'file_path'));
        $response = $this->service->preview($this->patient,$this->actor,$doc->id);
        $this->assertSame('image/png',$response->headers->get('Content-Type'));
        $this->assertSame($doc->checksum_sha256,hash('sha256',$response->getContent()));
        $this->assertSame(['uploaded','viewed'],DB::table('patient_document_events')->orderBy('id')->pluck('action')->all());
    }

    public function test_scope_and_type_isolation(): void
    {
        $this->upload();
        foreach ([[2,1,1,'clinical.view'],[1,2,1,'clinical.view'],[1,1,2,'clinical.view'],[1,1,1,'administrative.view']] as [$patient,$network,$unit,$permission]) {
            $this->patient->id = $patient;
            $this->access->network = $network;
            $this->access->unit = $unit;
            $this->access->permissions = [$permission];
            $this->assertCount(0,$this->service->history($this->patient,$this->actor));
            try {
                $this->service->preview($this->patient,$this->actor,1);
                $this->fail('Acesso indevido.');
            } catch (HttpExceptionInterface $e) { $this->assertSame(404,$e->getStatusCode()); }
        }
        $this->assertSame(1,DB::table('patient_document_events')->count());
    }

    public function test_create_only_cannot_read(): void
    {
        $this->access->permissions = ['clinical.create'];
        $this->upload();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $this->service->preview($this->patient,$this->actor,1);
    }

    public function test_view_only_cannot_attach(): void
    {
        $this->access->permissions = ['clinical.view'];
        try { $this->upload(); $this->fail('Gravacao indevida.'); }
        catch (HttpExceptionInterface $e) { $this->assertSame(403,$e->getStatusCode()); }
        $this->assertSame(0,DB::table('patient_documents')->count());
    }

    public function test_fake_extension_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->upload(UploadedFile::fake()->createWithContent('teste.pdf','texto simples'));
    }

    public function test_modified_file_is_blocked(): void
    {
        $this->upload();
        $doc = DB::table('patient_documents')->first();
        $this->disk->put($doc->file_path,str_repeat('x',$doc->file_size));
        try { $this->service->preview($this->patient,$this->actor,1); $this->fail('Arquivo alterado.'); }
        catch (HttpExceptionInterface $e) { $this->assertSame(409,$e->getStatusCode()); }
        $this->assertSame(1,DB::table('patient_document_events')->count());
    }
}
