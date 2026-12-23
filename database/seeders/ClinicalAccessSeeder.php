<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClinicalAccessSeeder extends Seeder
{
    public const RULES = [
        'patients.registration.view'=>['Abrir ficha cadastral no prontuário','patients.view'],
        'medical_records.summary.view'=>['Consultar resumo clínico','medical_records.view'],
        'medical_records.nursing.view'=>['Consultar acolhimentos e sinais vitais','medical_records.view'],
        'medical_records.nursing.create'=>['Registrar acolhimento','medical_records.create','nurse'],
        'medical_records.allergies.view'=>['Consultar alergias do acolhimento','medical_records.view'],
        'medical_records.encounters.view'=>['Consultar histórico de atendimentos','medical_records.view'],
        'medical_records.anamnesis.view'=>['Consultar anamnese','medical_records.update','doctor'],
        'medical_records.anamnesis.update'=>['Preencher ou atualizar anamnese','medical_records.update','doctor'],
        'medical_records.evolutions.view'=>['Consultar evoluções','medical_records.view'],
        'medical_records.evolutions.medical'=>['Registrar evolução médica','medical_records.create','doctor'],
        'medical_records.evolutions.nursing'=>['Registrar evolução de enfermagem','medical_records.create','nurse'],
        'prescriptions.print'=>['Imprimir prescrições','prescriptions.view'],
        'exams.print'=>['Imprimir solicitações de exames','exams.view'],
        'medical_records.supervise'=>['Supervisionar atendimento clínico',null],
        'medical_records.write_outside_encounter'=>['Autorizar edição fora da consulta quando o módulo permitir',null],
    ];
    // O cadastro dessas opções não cria fluxos de gravação.
    public const PLANNED = [
        'diagnoses'=>'Problemas e diagnósticos','scales'=>'Escalas','documents'=>'Atestados e documentos',
        'referrals'=>'Encaminhamentos','procedures'=>'Procedimentos','attachments'=>'Anexos e exames externos',
        'discharge'=>'Desfecho e retorno','incidents'=>'Intercorrências','notifications'=>'Notificações compulsórias',
    ];
    public function run(): void
    {
        $rules=self::RULES;
        foreach(self::PLANNED as $section=>$title){
            foreach(['view'=>'Consultar','create'=>'Registrar'] as $action=>$verb)
                $rules["medical_records.$section.$action"]=["[Planejado] $title · $verb",null];
        }
        DB::transaction(function() use($rules){
            foreach($rules as $slug=>$def){
                if(DB::table('permissions')->where('slug',$slug)->exists())continue;
                $id=DB::table('permissions')->insertGetId(['name'=>$def[0],'slug'=>$slug,'created_at'=>now(),'updated_at'=>now()]);
                if(!$def[1])continue;
                $roles=DB::table('permission_role as p')->join('permissions as a','p.permission_id','=','a.id')
                    ->join('roles as r','p.role_id','=','r.id')->where('a.slug',$def[1])->whereNull('r.deleted_at')
                    ->get(['r.id','r.slug','r.name']);
                foreach($roles as $r){
                    $group=$def[2]??null;
                    if($group==='doctor' && !in_array($r->slug,['doctor','medico','demo-v1-medico'],true))continue;
                    if($group==='nurse' && !in_array($r->slug,['nursing','enfermagem','demo-v1-enfermagem'],true))continue;
                    DB::table('permission_role')->insert(['permission_id'=>$id,'role_id'=>$r->id,'created_at'=>now(),'updated_at'=>now()]);
                }
            }
        });
    }
}
