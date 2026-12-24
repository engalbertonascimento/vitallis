<?php
namespace Tests\Feature;

use App\Services\AppointmentOutcome;
use Illuminate\Support\Facades\{DB,Route,Schema};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class AppointmentOutcomeTest extends TestCase
{
    private function dataForFinal(): array
    {
        return ['action'=>'final','revision'=>'0','conduct'=>'Teste','disposition'=>'follow_up','follow_up'=>'interval',
            'interval_value'=>30,'interval_unit'=>'days'];
    }
    public function test_partial_draft_is_valid(): void
    {
        $d=AppointmentOutcome::validateFields(['action'=>'draft','revision'=>0,'notes'=>'Teste']);
        $this->assertSame('draft',$d['action']);
    }
    public function test_empty_draft_rejected(): void
    {
        $this->expectException(ValidationException::class);
        AppointmentOutcome::validateFields(['action'=>'draft','revision'=>0]);
    }
    public function test_conclusion_requires_conduct(): void
    {
        $this->expectException(ValidationException::class);
        AppointmentOutcome::validateFields(['conduct'=>null]+$this->dataForFinal());
    }
    public function test_interval_requires_a_positive_number(): void
    {
        $this->expectException(ValidationException::class);
        AppointmentOutcome::validateFields(['interval_value'=>0]+$this->dataForFinal());
    }
    public function test_interval_is_not_retained_for_no_follow_up(): void
    {
        $data=AppointmentOutcome::validateFields(['follow_up'=>'none']+$this->dataForFinal());
        $this->assertNull($data['interval_unit']);
        $this->assertNull($data['interval_value']);
    }
    public function test_final_is_locked_and_stale_draft_rejected(): void
    {
        AppointmentOutcome::guardRevision(null,0);
        AppointmentOutcome::guardRevision((object)['status'=>'draft','revision'=>1],1);
        foreach([['final',1],['draft',2]] as [$status,$version]){
            try {
                AppointmentOutcome::guardRevision((object)['status'=>$status,'revision'=>$version],1);
                $this->fail('Alteração indevida.');
            }catch(HttpExceptionInterface $e){$this->assertSame(409,$e->getStatusCode());}
        }
    }
    public function test_route_and_isolated_migration(): void
    {
        $r=Route::getRoutes()->getByName('patients.discharge.store');
        $this->assertNotNull($r);
        $this->assertContains('auth',$r->middleware());
        $this->assertContains('permission:medical_records.discharge.create',$r->middleware());
        $this->assertSame('testing',app()->environment());
        $this->assertSame('sqlite',DB::connection()->getDriverName());
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        $m=require database_path('migrations/2026_12_24_160000_create_appointment_outcomes_table.php');
        $m->up();
        $this->assertTrue(Schema::hasColumns('appointment_outcomes',['patient_id','appointment_id','unit_id','network_id','author_id','role_id','revision','finalized_at']));
    }
}
