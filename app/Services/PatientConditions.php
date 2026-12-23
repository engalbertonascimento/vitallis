<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class PatientConditions
{
    public const LABELS = [
        'status'=>['active'=>'Ativo','monitoring'=>'Em acompanhamento','resolved'=>'Resolvido','inactive'=>'Inativo'],
        'category'=>['medication'=>'Medicamentosa','food'=>'Alimentar','environment'=>'Ambiental','other'=>'Outra','unknown'=>'Não informada'],
        'severity'=>['unknown'=>'Não informada','mild'=>'Leve','moderate'=>'Moderada','severe'=>'Grave'],
        'verification'=>['unknown'=>'Não informada','suspected'=>'Suspeita','confirmed'=>'Confirmada'],
        'review'=>['not_assessed'=>'Ainda não avaliado','none_known'=>'Sem alergias conhecidas','reported'=>'Alergias registradas; revisar situação'],
        'action'=>['created'=>'Registro criado','updated'=>'Registro atualizado','inactivated'=>'Registro inativado'],
    ];

    public static function scope(Patient $patient, $actor): ?object
    {
        $work = WorkContext::current($actor);
        if (!$work || !$work->network_id || !$work->unit_id || !$actor->active) return null;
        if (!$patient->networks()->where('networks.id',$work->network_id)->where('networks.active',true)->wherePivot('active',true)->exists()) return null;
        return $work;
    }

    public static function permission($actor, string $kind, string $action='view'): bool
    {
        if (!in_array($kind,['problem','allergy'],true)) return false;
        $group = $kind==='problem' ? 'diagnoses' : 'allergies';
        return $actor->hasPermission('patients.view')
            && $actor->hasPermission('medical_records.view')
            && $actor->hasPermission("medical_records.$group.view")
            && ($action==='view' || $actor->hasPermission("medical_records.$group.$action"));
    }

    public static function canWrite(Patient $patient, $actor, ?object $work, string $kind, string $action): bool
    {
        if (!$work || !$patient->active || !self::permission($actor,$kind,$action)) return false;
        if ($actor->hasPermission('medical_records.supervise') || $actor->hasPermission('medical_records.write_outside_encounter')) return true;
        // A enfermagem pode registrar alergias durante o acolhimento; demais
        // registros seguem a regra de atendimento em andamento do prontuario.
        if ($kind==='allergy' && $action==='create' && $actor->hasPermission('medical_records.nursing.create')) return true;
        return Appointment::query()->where('patient_id',$patient->id)->where('network_id',$work->network_id)
            ->where('unit_id',$work->unit_id)->where('professional_user_id',$actor->id)
            ->where('status','in_progress')->exists();
    }

    public static function entries(Patient $patient, object $work): Builder
    {
        return DB::table('patient_clinical_entries')->where('patient_id',$patient->id)
            ->where('network_id',$work->network_id)->where('unit_id',$work->unit_id);
    }

    public static function reviews(Patient $patient, object $work): Builder
    {
        return DB::table('patient_allergy_reviews')->where('patient_id',$patient->id)
            ->where('network_id',$work->network_id)->where('unit_id',$work->unit_id);
    }

    public static function snapshot(object $row): array
    {
        return array_intersect_key((array)$row,array_flip([
            'label','code','category','reaction','severity','verification','status','onset_date','notes','version',
        ]));
    }

    public static function event(object $work, int $entry, string $action, ?array $before, array $after, ?string $reason=null): void
    {
        DB::table('patient_clinical_entry_events')->insert([
            'entry_id'=>$entry,'actor_user_id'=>$work->user_id,'actor_role_id'=>$work->role_id,
            'action'=>$action,'before_data'=>$before===null?null:json_encode($before,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
            'after_data'=>json_encode($after,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
            'reason'=>$reason,'created_at'=>now(),
        ]);
    }

    public static function review(Patient $patient, object $work, string $status, ?string $notes): void
    {
        DB::table('patient_allergy_reviews')->insert([
            'patient_id'=>$patient->id,'network_id'=>$work->network_id,'unit_id'=>$work->unit_id,
            'status'=>$status,'notes'=>$notes,'actor_user_id'=>$work->user_id,'actor_role_id'=>$work->role_id,'created_at'=>now(),
        ]);
    }
}
