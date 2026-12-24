<?php

namespace Tests\Feature;

use App\Models\{Appointment,Network,NursingAssessment,Patient,Permission,Role,Schedule,Unit,User};
use App\Services\UserPasswordService;
use Illuminate\Support\Facades\{Artisan,DB};
use Tests\TestCase;

class PatientConditionsTest extends TestCase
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
        return Appointment::create(['network_id'=>$unit->network_id,'unit_id'=>$unit->id,'schedule_id'=>$schedule->id,
            'patient_id'=>$this->patient->id,'professional_user_id'=>$this->doctor->id,'created_by_user_id'=>$this->doctor->id,
            'starts_at'=>now()->startOfHour(),'ends_at'=>now()->startOfHour()->addMinutes(30),'status'=>'in_progress']);
    }

    private function activate(Unit $unit): void
    {
        $this->actingAs($this->doctor)->withSession([
            'vitallis_password_fingerprint'=>UserPasswordService::fingerprint($this->doctor),
            'work.key'=>implode('/',[$this->role->id,$unit->network_id,$unit->id,0]),
        ]);
    }

    private function allergy(): array
    {
        return ['label'=>'Agente ficticio QA','category'=>'medication','reaction'=>'Reacao ficticia QA',
            'severity'=>'unknown','verification'=>'suspected','status'=>'active'];
    }

    private function problem(): array
    {
        return ['label'=>'Condicao ficticia QA','status'=>'active','code'=>'QA','notes'=>'Observacao QA'];
    }

    private function store(string $kind,array $payload,?Patient $patient=null)
    {
        return $this->postJson(route('patients.conditions.store',['patient'=>$patient??$this->patient,'kind'=>$kind]),$payload);
    }

    private function tab()
    {
        return $this->get(route('patients.show',['patient'=>$this->patient,'tab'=>'conditions']));
    }

    public function test_aba_renderiza_registros_sem_abrir_nova_aba(): void
    {
        $this->tab()->assertOk()->assertSee('Problemas e alergias')->assertSee('Ainda não avaliado');
        $this->store('problem',$this->problem())->assertRedirect();
        $this->store('allergy',$this->allergy())->assertRedirect();
        $this->tab()->assertOk()->assertSee('Condicao ficticia QA')->assertSee('Agente ficticio QA')->assertSee('Atenção: alergias ativas registradas nesta unidade');
        $this->get(route('patients.show',['patient'=>$this->patient,'tab'=>'allergies']))->assertOk()->assertSee('Problemas e alergias');
        $this->assertDatabaseCount('patient_clinical_entries',2);
        $this->assertDatabaseCount('patient_clinical_entry_events',2);
    }

    public function test_atualiza_inativa_e_preserva_auditoria_com_versao(): void
    {
        $this->store('problem',$this->problem())->assertRedirect();
        $id=DB::table('patient_clinical_entries')->value('id');
        $params=['patient'=>$this->patient,'kind'=>'problem','entry'=>$id];
        $this->putJson(route('patients.conditions.update',$params),
            array_merge($this->problem(),['status'=>'resolved','version'=>1,'reason'=>'Revisao QA']))->assertRedirect();
        $this->assertDatabaseHas('patient_clinical_entries',['id'=>$id,'status'=>'resolved','version'=>2]);
        $this->putJson(route('patients.conditions.update',$params),
            $this->problem()+['version'=>1,'reason'=>'Versao antiga QA'])->assertUnprocessable();
        $this->patchJson(route('patients.conditions.inactivate',$params),['version'=>2,'reason'=>'Correcao clinica QA'])->assertRedirect();
        $this->assertDatabaseHas('patient_clinical_entries',['id'=>$id,'status'=>'inactive','version'=>3]);
        $this->assertDatabaseCount('patient_clinical_entry_events',3);
        $this->assertDatabaseHas('patient_clinical_entry_events',['entry_id'=>$id,'action'=>'inactivated','actor_user_id'=>$this->doctor->id,'reason'=>'Correcao clinica QA']);
        $this->tab()->assertOk()->assertSee('Correcao clinica QA')->assertSee('Revisao QA');
    }

    public function test_nao_permite_ausencia_de_alergias_com_alergia_ativa(): void
    {
        $url=route('patients.conditions.review',$this->patient);
        $this->postJson($url,['status'=>'none_known','notes'=>'Avaliacao QA'])->assertRedirect();
        $this->tab()->assertOk()->assertSee('Sem alergias conhecidas')->assertSee('Avaliacao QA');
        $this->store('allergy',$this->allergy())->assertRedirect();
        $this->postJson($url,['status'=>'none_known','notes'=>'Avaliacao QA'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('reported',DB::table('patient_allergy_reviews')->orderByDesc('id')->value('status'));
    }

    public function test_nao_le_nem_altera_registro_da_outra_unidade(): void
    {
        $this->store('allergy',$this->allergy())->assertRedirect();
        $id=DB::table('patient_clinical_entries')->value('id');
        $this->activate($this->otherUnit);
        $this->tab()->assertOk()->assertDontSee('Agente ficticio QA');
        $this->putJson(route('patients.conditions.update',['patient'=>$this->patient,'kind'=>'allergy','entry'=>$id]),
            $this->allergy()+['version'=>1,'reason'=>'Tentativa QA'])->assertNotFound();
        $this->assertDatabaseHas('patient_clinical_entries',['id'=>$id,'version'=>1]);
    }

    public function test_bloqueio_outra_rede_e_sem_permissao_de_criacao(): void
    {
        $this->store('problem',$this->problem(),$this->foreignPatient)->assertForbidden();
        $permission=Permission::whereSlug('medical_records.diagnoses.create')->firstOrFail();
        $this->role->permissions()->detach($permission->id);
        $this->store('problem',$this->problem())->assertForbidden();
        $this->assertDatabaseCount('patient_clinical_entries',0);
    }

    public function test_sem_atendimento_e_sem_excecao_nao_grava(): void
    {
        Appointment::where('professional_user_id',$this->doctor->id)->update(['status'=>'completed']);
        $this->store('problem',$this->problem())->assertForbidden();
        $this->tab()->assertOk();
    }

    public function test_recepcao_nao_acessa_aba_nem_grava(): void
    {
        $r=Role::whereSlug('reception')->firstOrFail();
        $this->doctor->roles()->attach($r->id,['network_id'=>$this->network->id,'unit_id'=>$this->unit->id,'active'=>true]);
        $this->withSession(['work.key'=>implode('/',[$r->id,$this->network->id,$this->unit->id,0])]);
        $this->tab()->assertForbidden();
        $this->store('allergy',$this->allergy())->assertForbidden();
    }

    public function test_relato_do_acolhimento_preservado_sem_conversao_automatica(): void
    {
        $p=Permission::whereSlug('medical_records.nursing.view')->firstOrFail();
        $this->role->permissions()->syncWithoutDetaching([$p->id]);
        NursingAssessment::create(['patient_id'=>$this->patient->id,'network_id'=>$this->network->id,
            'unit_id'=>$this->unit->id,'professional_user_id'=>$this->doctor->id,'allergies'=>'Relato textual QA']);
        $this->tab()->assertOk()->assertSee('Relato textual QA')->assertSee('Relatos anteriores do acolhimento');
        $this->assertDatabaseCount('patient_clinical_entries',0);
        $this->assertDatabaseCount('patient_allergy_reviews',0);
    }
    public function test_panorama_e_exames_respeitam_isolamento_e_permissoes(): void
    {
        $this->role->permissions()->syncWithoutDetaching(Permission::whereIn('slug',[
            'medical_records.summary.view','exams.view',
        ])->pluck('id')->all());
        $this->store('problem',$this->problem())->assertRedirect();
        $this->store('allergy',$this->allergy())->assertRedirect();
        foreach ([$this->unit,$this->otherUnit] as $unit) {
            $appointment=Appointment::where('unit_id',$unit->id)->where('patient_id',$this->patient->id)->firstOrFail();
            $scope=['patient_id'=>$this->patient->id,'network_id'=>$unit->network_id,'unit_id'=>$unit->id,
                'professional_user_id'=>$this->doctor->id];
            $encounter=\App\Models\MedicalEncounter::create($scope+[
                'appointment_id'=>$appointment->id,'created_by_user_id'=>$this->doctor->id,
                'started_at'=>now(),'status'=>'in_progress',
            ]);
            $exam=\App\Models\MedicalExamRequest::create($scope+[
                'medical_encounter_id'=>$encounter->id,'priority'=>'routine','status'=>'requested','requested_at'=>now(),
            ]);
            $exam->items()->create(['exam_category'=>'QA','exam_name'=>$unit->id===$this->unit->id?'Exame local QA':'Exame externo QA']);
        }
        $url=route('patients.show',['patient'=>$this->patient,'tab'=>'summary']);
        $examsUrl=route('patients.show',['patient'=>$this->patient,'tab'=>'exams']);
        $this->get($url)->assertOk()->assertSee('Panorama')->assertSee('Condicao ficticia QA')->assertSee('Agente ficticio QA')->assertDontSee('Exame local QA')->assertDontSee('Exame externo QA');
        $this->get($examsUrl)->assertOk()->assertSee('Exame local QA')->assertDontSee('Exame externo QA');
        $this->role->permissions()->detach(Permission::whereSlug('exams.view')->firstOrFail()->id);
        $this->get($url)->assertOk()->assertDontSee('Exame local QA')->assertDontSee('Exame externo QA');
        $this->get($examsUrl)->assertForbidden();
    }

}
