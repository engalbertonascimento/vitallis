<?php

namespace Tests\Feature;

use App\Models\{Appointment,Network,Role,Schedule,Unit,User};
use App\Services\{ClinicAgenda,ClinicCash,UserPasswordService,ClinicalEvolutionWorkflow};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ClinicOperationsTest extends TestCase
{
    private User $user;
    private Role $role;
    private array $scope;
    private Appointment $visit;

    protected function setUp(): void
    {
        parent::setUp();
        if(!app()->environment('testing') || config('database.default')!=='sqlite' ||
            config('database.connections.sqlite.database')!==':memory:' || config('database.connections.sqlite.url'))
            throw new \RuntimeException('Teste restrito a SQLite em memória.');
        DB::purge('sqlite');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        $this->assertSame(0,Artisan::call('migrate',['--force'=>true]));
        $this->withoutVite();
        $this->travelTo(now()->setTime(9,0));
        $net=Network::create(['name'=>'Rede teste','active'=>true]);
        $unit=Unit::create(['network_id'=>$net->id,'name'=>'Clínica teste','active'=>true]);
        $this->scope=['network_id'=>$net->id,'unit_id'=>$unit->id];
        $this->role=Role::create(['name'=>'Teste','slug'=>'clinic-test','active'=>true,'scope_type'=>'global']);
        $this->user=User::create(['name'=>'Teste local','email'=>'clinica@example.test','password'=>'Definitiva!12345','active'=>true]);
        $this->user->roles()->attach($this->role->id,$this->scope+['active'=>true]);
        $this->grant(['patients.view','appointments.view','appointments.create','appointments.checkin','appointments.start','appointments.complete']);
        DB::table('unit_settings')->insert(['unit_id'=>$unit->id,'accepts_appointments'=>1,'accepts_walk_ins'=>1]);
        $pid=DB::table('patients')->insertGetId(['name'=>'Paciente de teste','active'=>true]);
        DB::table('patient_network')->insert(['patient_id'=>$pid,'network_id'=>$net->id,'active'=>1]);
        $schedule=Schedule::create($this->scope+['professional_user_id'=>$this->user->id,'name'=>'Teste local','starts_on'=>today()->subDay(),
            'weekday'=>today()->dayOfWeek,'starts_at'=>'08:00:00','ends_at'=>'17:00:00','slot_duration_minutes'=>30,'slot_capacity'=>1,'active'=>true]);
        $this->visit=Appointment::create($this->scope+['patient_id'=>$pid,'schedule_id'=>$schedule->id,'professional_user_id'=>$this->user->id,
            'created_by_user_id'=>$this->user->id,'starts_at'=>today()->setTime(10,0),'ends_at'=>today()->setTime(10,30),'status'=>'scheduled']);
        $this->actingAs($this->user)->withSession(['work.key'=>implode('/',[$this->role->id,$net->id,$unit->id,0]),
            'vitallis_password_fingerprint'=>UserPasswordService::fingerprint($this->user)]);
    }
    private function grant(array $slugs): void
    {
        foreach($slugs as $slug){
            $id=DB::table('permissions')->where('slug',$slug)->value('id')??DB::table('permissions')->insertGetId(['slug'=>$slug,'name'=>$slug]);
            $this->role->permissions()->syncWithoutDetaching([$id]);
        }
    }
    private function booking(): array
    {
        return ['schedule_id'=>$this->visit->schedule_id,'patient_id'=>$this->visit->patient_id,'date'=>today()->toDateString(),'time'=>'12:00'];
    }
    private function outcome(string $status): void
    {
        DB::table('appointment_outcomes')->insert($this->scope+['appointment_id'=>$this->visit->id,'patient_id'=>$this->visit->patient_id,
            'author_id'=>$this->user->id,'role_id'=>$this->role->id,'status'=>$status,'conduct'=>'Dado clínico restrito',
            'follow_up'=>'interval','interval_unit'=>'weeks','interval_value'=>2]);
    }
    private function payment(string $action,array $changes=[]): array
    {
        return $changes+['action'=>$action,'unit_id'=>$this->scope['unit_id'],'token'=>(string)Str::uuid(),'day'=>today()->toDateString()];
    }
    public function test_cash_scope_reversal_and_closing(): void
    {
        $url=route('clinic.cash.post');
        $this->get(route('clinic.cash'))->assertForbidden();
        $this->grant(['clinic_cash.view','clinic_cash.receive','clinic_cash.reverse','clinic_cash.close']);
        $this->visit->update(['status'=>'completed']);
        $p=$this->payment('receive',['appointment_id'=>$this->visit->id,'amount'=>'127,05','method'=>'pix']);
        $this->post($url,['unit_id'=>999]+$p)->assertSessionHasErrors('day');
        $this->post($url,$p)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clinic_cash_entries',['cents'=>12705]);
        $this->get(route('clinic.cash'))->assertOk()->assertSee('127,05');
        $this->post($url,$p)->assertSessionHasErrors('token');
        $this->post($url,['token'=>(string)Str::uuid()]+$p)->assertSessionHasErrors('appointment_id');
        $this->post($url,$this->payment('reverse',['entry'=>1,'reason'=>'Correção']))->assertSessionHasNoErrors();
        $this->assertSame(0,(int)DB::table('clinic_cash_entries')->sum('cents'));
        $this->post($url,$this->payment('close',['last'=>1]))->assertSessionHasErrors('last');
        $this->post($url,$this->payment('close',['last'=>2]))->assertSessionHasNoErrors();
        $this->post($url,$p)->assertSessionHasErrors('day');
        $this->assertDatabaseCount('clinic_cash_entries',3);
    }
    public function test_return_schedule_is_unique_and_does_not_expose_clinical_text(): void
    {
        $this->get(route('clinic.returns'))->assertForbidden();
        $this->grant(['appointments.returns']);
        $this->visit->update(['status'=>'completed']);
        $this->outcome('final');
        $this->get(route('clinic.returns'))->assertOk()->assertSee('Paciente de teste')->assertDontSee('Dado clínico restrito');
        $this->get(route('appointments.create',['return_from'=>$this->visit->id]))->assertOk()->assertSee('Retorno de');
        $data=['return_from'=>$this->visit->id,'date'=>today()->addWeeks(2)->toDateString()]+$this->booking();
        $this->post(route('appointments.store'),$data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clinic_bookings',['origin_id'=>$this->visit->id]);
        $this->post(route('appointments.store'),['time'=>'14:00']+$data)->assertSessionHasErrors('patient_id');
        $this->assertDatabaseCount('appointments',2);
        $this->get(route('clinic.returns'))->assertOk()->assertSee('Nenhum retorno');
        Appointment::whereKeyNot($this->visit->id)->update(['status'=>'cancelled']);
        $this->get(route('clinic.returns'))->assertSee('Paciente de teste');
    }
    public function test_today_only_checkin_and_triage_handoff(): void
    {
        $a=$this->visit;
        $a->update(['starts_at'=>now()->addDay()]);
        $this->patch(route('appointments.checkin',$a))->assertSessionHasErrors('appointment');
        $a->update(['starts_at'=>today()->setTime(10,0)]);
        DB::table('unit_settings')->update(['requires_nursing_triage'=>true]);
        $this->patch(route('appointments.checkin',$a))->assertSessionHasNoErrors();
        $this->patch(route('appointments.start',$a))->assertSessionHasErrors('appointment');
        $this->assertSame('waiting',$a->refresh()->status);
        $this->grant(['medical_records.view','medical_records.create','medical_records.nursing.view','medical_records.nursing.create','medical_records.allergies.view']);
        $this->get(route('attendance.index'))->assertOk()->assertSee('Acolher');
        $this->post(route('nursing.store',$a->patient_id),['appointment_id'=>$a->id,'chief_complaint'=>'Teste'])->assertSessionHasNoErrors();
        $this->patch(route('appointments.start',$a))->assertSessionHasNoErrors();
        $this->assertSame('in_progress',$a->refresh()->status);
        $this->outcome('draft');
        $this->patch(route('appointments.complete',$a))->assertSessionHas('clinic_draft_warning',$a->id);
        $this->assertSame('in_progress',$a->refresh()->status);
        DB::table('appointment_outcomes')->update(['status'=>'final']);
        $this->patch(route('appointments.complete',$a))->assertSessionHasNoErrors();
        $this->assertSame('completed',$a->refresh()->status);
    }
    public function test_closed_day_and_walk_in(): void
    {
        DB::table('unit_operating_hours')->insert(['unit_id'=>$this->scope['unit_id'],'weekday'=>today()->dayOfWeek,'is_open'=>false]);
        $url=route('appointments.store');
        $this->post($url,$this->booking())->assertSessionHasErrors('outside_hours');
        DB::table('unit_settings')->update(['accepts_appointments'=>false]);
        $this->post($url,$this->booking())->assertSessionHasErrors('date');
        $this->post($url,['walk_in'=>1,'outside_hours'=>1]+$this->booking())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clinic_bookings',['walk_in'=>1,'outside_hours'=>1]);
        $this->post($url,['walk_in'=>1,'date'=>today()->addWeek()->toDateString()]+$this->booking())->assertSessionHasErrors('date');
    }
    public function test_documents_require_own_open_visit_and_unit(): void
    {
        $a=$this->visit;
        $url=route('clinic.issue',$a->patient_id);
        $this->post($url,[])->assertForbidden();
        $this->grant(['medical_records.view','medical_records.documents.view','medical_records.documents.create']);
        DB::table('professional_registrations')->insert(['user_id'=>$this->user->id,'registration_number'=>'TESTE','registration_state'=>'BA','council'=>'TESTE','active'=>1]);
        $data=['appointment_id'=>$a->id,'kind'=>'referral','registration_id'=>1,'body'=>'Texto <teste>','token'=>(string)Str::uuid()];
        $this->post($url,$data)->assertNotFound();
        $this->post($url,['registration_id'=>999]+$data)->assertSessionHasErrors('registration_id');
        $a->update(['status'=>'in_progress']);
        $this->post($url,$data)->assertSessionHasNoErrors();
        $this->get(route('patients.show',['patient'=>$a->patient_id,'tab'=>'documents']))->assertOk()->assertSee('Abrir para impressão');
        $this->get(route('clinic.print',[$a->patient_id,1]))->assertOk()->assertSee('Texto &lt;teste&gt;',false);
        $this->post($url,$data)->assertSessionHasErrors('token');
        $this->assertDatabaseCount('clinic_documents',1);
    }
    public function test_specialties_and_prices(): void
    {
        foreach(['nutrition','psychology','physiotherapy'] as $key)
            $this->assertSame($key,ClinicalEvolutionWorkflow::typeForPermissions([$key=>'Novo perfil']));
        $this->assertNull(ClinicalEvolutionWorkflow::typeForPermissions(['medical'=>'M','nutrition'=>'N']));
        $this->assertSame(1250,ClinicCash::cents('12,5'));
        $this->expectException(ValidationException::class);
        ClinicCash::cents('0');
    }
    public function test_second_unit_cannot_see_first_unit_operations(): void
    {
        $this->grant(['appointments.returns','clinic_cash.view','clinic_cash.receive','medical_records.view','medical_records.documents.view']);
        $this->visit->update(['status'=>'completed']);
        $this->outcome('final');
        $other=Unit::create(['name'=>'Outra unidade','network_id'=>$this->scope['network_id'],'active'=>true]);
        $this->user->roles()->attach($this->role->id,['network_id'=>$other->network_id,'unit_id'=>$other->id,'active'=>true]);
        $this->withSession(['work.key'=>implode('/',[$this->role->id,$other->network_id,$other->id,0])]);
        $this->get(route('clinic.returns'))->assertOk()->assertDontSee('Paciente de teste');
        $this->get(route('clinic.cash'))->assertOk()->assertDontSee('Paciente de teste');
        $this->post(route('clinic.cash.post'),$this->payment('receive',['unit_id'=>$other->id,'appointment_id'=>$this->visit->id,
            'method'=>'cash','amount'=>'90']))->assertSessionHasErrors('appointment_id');
        $this->assertDatabaseCount('clinic_cash_entries',0);
    }
    public function test_ambiguous_open_encounters_require_selection(): void
    {
        $this->grant(['medical_records.view','medical_records.anamnesis.view','medical_records.anamnesis.update','medical_records.update',
            'medical_records.evolutions.view','medical_records.create','medical_records.evolutions.nutrition','medical_records.nursing.view']);
        $this->get(route('appointments.index'))->assertOk()->assertSee('Demanda espontânea');
        $other=$this->visit->replicate();
        $other->starts_at=today()->setTime(11,0);
        $other->ends_at=today()->setTime(11,30);
        $other->save();
        foreach([$this->visit,$other] as $visit){
            $this->patch(route('appointments.checkin',$visit))->assertSessionHasNoErrors();
            $this->patch(route('appointments.start',$visit))->assertSessionHasNoErrors();
        }
        $params=['patient'=>$this->visit->patient_id,'tab'=>'anamnesis'];
        $this->get(route('patients.show',$params))->assertOk()->assertSee('Selecione a consulta')->assertDontSee('name="chief_complaint"',false);
        $id=DB::table('medical_encounters')->where('appointment_id',$this->visit->id)->value('id');
        $this->get(route('patients.show',$params+['episode'=>$id]))->assertOk()->assertSee('name="chief_complaint"',false);
        $this->get(route('patients.show',['tab'=>'evolutions','episode'=>$id]+$params))->assertOk()->assertSee('Relato alimentar e rotina');
    }
    public function test_calendar_guard_and_month_end(): void
    {
        $this->assertSame('2027-02-28',ClinicAgenda::suggested((object)['starts_at'=>'2027-01-31','interval_unit'=>'months','interval_value'=>1])->toDateString());
        DB::table('unit_operating_hours')->insert(['unit_id'=>$this->scope['unit_id'],'weekday'=>1,'is_open'=>1,'opens_at'=>'07:00','closes_at'=>'18:00']);
        $this->assertFalse(ClinicAgenda::checkHours($this->scope['unit_id'],1,'07:00','18:00',false));
        $this->assertTrue(ClinicAgenda::checkHours($this->scope['unit_id'],1,'07:00','18:01',true));
        DB::table('unit_settings')->update(['operates_24h'=>true]);
        $this->assertFalse(ClinicAgenda::checkHours($this->scope['unit_id'],1,'07:00','23:00',false));
    }
}
