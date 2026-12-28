<?php

namespace Tests\Feature;

use App\Models\{Appointment,Network,NursingAssessment,Patient,Permission,Role,Schedule,Unit,User};
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan,DB};
use Tests\TestCase;

class PatientJourneyTest extends TestCase
{
    private Network $network;
    private Unit $unit;
    private Unit $otherUnit;
    private Unit $foreignUnit;
    private Patient $patient;
    private Patient $foreignPatient;
    private User $doctor;
    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:',
            'database.connections.sqlite.url'=>null,'session.driver'=>'array','cache.default'=>'array']);
        DB::purge('sqlite');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        $this->assertSame(0,Artisan::call('migrate',['--force'=>true]));
        $this->assertSame(0,Artisan::call('db:seed',['--force'=>true]));
        $this->withoutVite();
        $this->network=Network::create(['name'=>'Rede QA','active'=>true]);
        $other=Network::create(['name'=>'Rede externa QA','active'=>true]);
        $this->unit=Unit::create(['name'=>'Unidade QA','network_id'=>$this->network->id,'active'=>true]);
        $this->otherUnit=Unit::create(['name'=>'Outra unidade QA','network_id'=>$this->network->id,'active'=>true]);
        $this->foreignUnit=Unit::create(['name'=>'Outra rede QA','network_id'=>$other->id,'active'=>true]);
        $this->patient=$this->makePatient($this->unit,'Paciente QA');
        $this->foreignPatient=$this->makePatient($this->foreignUnit,'Paciente externo QA');
        $this->role=Role::whereSlug('doctor')->firstOrFail();
        $this->doctor=User::create(['name'=>'Medico QA','email'=>'medico-registro@example.test','password'=>'Original!12345','active'=>true]);
        $this->doctor->roles()->attach($this->role->id,['network_id'=>$this->network->id,'unit_id'=>$this->unit->id,'active'=>true]);
        $this->doctor->roles()->attach($this->role->id,['network_id'=>$this->network->id,'unit_id'=>$this->otherUnit->id,'active'=>true]);
        $this->makeAppointment($this->unit);
        $this->makeAppointment($this->otherUnit);
        $this->activate($this->unit);
    }

    private function makePatient(Unit $unit,string $name): Patient
    {
        $p=Patient::create(['name'=>$name,'active'=>true]);
        $p->networks()->attach($unit->network_id,['origin_unit_id'=>$unit->id,'active'=>true,'first_registered_at'=>now()]);
        return $p;
    }

    private function makeAppointment(Unit $unit): Appointment
    {
        $schedule=Schedule::create(['network_id'=>$unit->network_id,'unit_id'=>$unit->id,
            'professional_user_id'=>$this->doctor->id,'name'=>'Agenda QA','starts_on'=>now()->toDateString(),
            'weekday'=>now()->dayOfWeek,'starts_at'=>'08:00','ends_at'=>'18:00','active'=>true]);
        $appointment = Appointment::create(['network_id'=>$unit->network_id,'unit_id'=>$unit->id,'schedule_id'=>$schedule->id,
            'patient_id'=>$this->patient->id,'professional_user_id'=>$this->doctor->id,'created_by_user_id'=>$this->doctor->id,
            'starts_at'=>now()->startOfHour(),'ends_at'=>now()->startOfHour()->addMinutes(30),'status'=>'in_progress']);
        \App\Services\PatientMovement::enter($appointment,$this->doctor->id,'medical',now(),null);
        return $appointment;
    }

    private function activate(Unit $unit): void
    {
        $this->actingAs($this->doctor)->withSession([
            'vitallis_password_fingerprint'=>UserPasswordService::fingerprint($this->doctor),
            'work.key'=>implode('/',[$this->role->id,$unit->network_id,$unit->id,0]),
        ]);
    }

    private function journey(array $filters=[]){
        return $this->get(route('patients.show',array_merge(['patient'=>$this->patient,'tab'=>'journey'],$filters)));
    }
    private function grant(string $slug): void {
        $this->role->permissions()->syncWithoutDetaching([Permission::whereSlug($slug)->firstOrFail()->id]);
    }
    public function test_jornada_local_e_filtro_nao_autorizado(): void {
        $this->grant('medical_records.encounters.view');
        $response = $this->journey()->assertOk()->assertSee('Jornada do paciente')->assertSee('1 registros');
        $dom = new \DOMDocument();
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $rows = $xpath->query('//article[contains(concat(" ", normalize-space(@class), " "), " vj-row ")]');
        $this->assertSame(1, $rows->length);
        $this->assertStringNotContainsString('Outra unidade QA', $rows->item(0)->textContent);
        $this->journey(['journey_unit'=>$this->otherUnit->id])->assertForbidden();
    }
    public function test_jornada_bloqueia_outra_unidade_mesmo_com_permissao(): void {
        $this->grant('medical_records.encounters.view');
        $this->grant('medical_records.journey.network');
        $this->journey()->assertOk()->assertSee('1 registros');
        $this->journey(['journey_unit'=>$this->otherUnit->id])->assertForbidden();
        $this->journey(['journey_unit'=>$this->foreignUnit->id])->assertForbidden();
    }
    public function test_jornada_bloqueia_outra_rede_mesmo_com_vinculos(): void {
        $this->grant('medical_records.encounters.view');
        $this->grant('medical_records.journey.networks');
        $this->makeAppointment($this->foreignUnit);
        $this->journey()->assertOk()->assertSee('1 registros');
        $this->doctor->roles()->attach($this->role->id,['network_id'=>$this->foreignUnit->network_id,'unit_id'=>$this->foreignUnit->id,'active'=>true]);
        $this->journey()->assertOk()->assertSee('1 registros');
        $this->patient->networks()->attach($this->foreignUnit->network_id,['origin_unit_id'=>$this->foreignUnit->id,'active'=>true]);
        $this->journey()->assertOk()->assertSee('1 registros');
    }
    public function test_sem_atendimento_ativo(): void {
        $this->grant('medical_records.encounters.view');
        Appointment::query()->update(['status'=>'completed']);
        DB::table('patient_movements')->update(['exited_at'=>now(),'exited_by'=>$this->doctor->id]);
        $this->journey()->assertOk()->assertSee('Finalizado');
    }
}
