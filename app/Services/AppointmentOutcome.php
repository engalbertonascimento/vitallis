<?php
namespace App\Services;

use App\Models\{Patient, User};
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\ValidationException;

final class AppointmentOutcome
{
    public const DISPOSITIONS=['discharged'=>'Alta do atendimento','follow_up'=>'Manter acompanhamento','referred'=>'Encaminhamento','other'=>'Outro'];
    public const FOLLOW=['none'=>'Sem retorno previsto','as_needed'=>'Se necessário','interval'=>'Em prazo definido'];
    public const UNITS=['days'=>'Dia(s)','weeks'=>'Semana(s)','months'=>'Mês(es)'];

    public static function context(Patient $patient, User $actor, bool $write=false): object
    {
        $work=PatientConditions::scope($patient,$actor);
        abort_unless($work && $work->role_id && (int)$work->user_id===(int)$actor->id
            && $actor->hasPermission('patients.view') && $actor->hasPermission('medical_records.view')
            && $actor->hasPermission('medical_records.discharge.view')
            && (!$write || ($patient->active && $actor->hasPermission('medical_records.discharge.create'))),403);
        return $work;
    }

    private static function appointments(int $patientId,object $work)
    {
        return DB::table('appointments as a')->whereNull('a.deleted_at')
            ->where('a.patient_id',$patientId)->where('a.unit_id',$work->unit_id)
            ->where('a.network_id',$work->network_id);
    }

    public static function page(Patient $patient, User $actor): array
    {
        $work=self::context($patient,$actor);
        $current=null;
        if($patient->active && $actor->hasPermission('medical_records.discharge.create')){
            $open=self::appointments($patient->id,$work)->where('a.status','in_progress')
                ->where('a.professional_user_id',$actor->id)->whereNull('a.completed_at')
                ->orderByDesc('a.starts_at')->limit(2)->get(['a.id','a.starts_at']);
            if($open->count()===1)$current=$open->first();
            $ambiguous=$open->count()>1;
        }
        $query=self::appointments($patient->id,$work)
            ->join('appointment_outcomes as o',function($join){
                $join->on('o.appointment_id','=','a.id')->on('o.patient_id','=','a.patient_id')
                    ->on('o.network_id','=','a.network_id')->on('o.unit_id','=','a.unit_id');
            })->join('users as u','u.id','=','o.author_id')
            ->where(function($q)use($actor,$work){
                $q->where('o.status','final')->orWhere(function($draft)use($actor,$work){
                    $draft->where('o.status','draft')->where('o.author_id',$actor->id)->where('o.role_id',$work->role_id);
                });
            });
        if($current && DB::table('appointment_outcomes')->where('appointment_id',$current->id)->exists()
            && !(clone $query)->where('a.id',$current->id)->exists())$current=null;
        $history=(clone $query)->where('a.id','!=',$current?->id ?? 0)
            ->orderByDesc('a.starts_at')->orderByDesc('a.id')
            ->simplePaginate(12,['a.id as aid','a.starts_at','o.status','o.disposition','u.name as author'],'outcome_page')
            ->appends(['tab'=>'discharge']);
        $selected=request()->query('outcome');
        if($selected!==null)abort_unless(is_string($selected) && ctype_digit($selected) && (int)$selected>0,404);
        $id=(int)($selected ?? $current?->id ?? $history->items()[0]->aid ?? 0);
        $record=$id ? (clone $query)->where('a.id',$id)->first(['o.*','a.starts_at','u.name as author']) : null;
        $isCurrent=$current && (int)$current->id===$id;
        abort_if($id && !$isCurrent && !$record,404);
        $editable=$isCurrent && (!$record || $record->status==='draft');
        $activeRecord=$current ? (clone $query)->where('a.id',$current->id)->first(['o.status']) : null;
        return compact('history','record','current','editable','activeRecord','id')+['ambiguous'=>$ambiguous??false];
    }

    public static function validateFields(array $input): array
    {
        $final=($input['action']??'')==='final';
        $required=$final?'required':'nullable';
        $interval=($input['follow_up']??'')==='interval';
        $rules=[
            'action'=>'required|in:draft,final','revision'=>'required|integer|min:0',
            'disposition'=>$required.'|string|in:'.implode(',',array_keys(self::DISPOSITIONS)),
            'conduct'=>$required.'|string|max:4000','instructions'=>'nullable|string|max:4000',
            'notes'=>'nullable|string|max:2000',
            'follow_up'=>$required.'|string|in:'.implode(',',array_keys(self::FOLLOW)),
            'interval_value'=>($interval && $final?'required':'nullable').'|integer|min:1|max:999',
            'interval_unit'=>($interval && $final?'required':'nullable').'|string|in:'.implode(',',array_keys(self::UNITS)),
        ];
        if(!$interval)$input['interval_value']=$input['interval_unit']=null;
        $v=Validator::make($input,$rules,[
            'required'=>'Preencha o campo :attribute.', 'max.string'=>'O campo :attribute aceita até :max caracteres.',
            'interval_value.integer'=>'Use um número inteiro para o prazo.',
            'interval_value.min'=>'O prazo deve ser positivo.', 'interval_value.max'=>'O prazo máximo é 999.',
            'in'=>'Opção inválida em :attribute.'
        ],['conduct'=>'conduta final','disposition'=>'desfecho','follow_up'=>'retorno','interval_value'=>'prazo','interval_unit'=>'unidade do prazo']);
        $data=$v->validate();
        if(!$final && !array_filter(array_intersect_key($data,array_flip(['disposition','conduct','instructions','notes','follow_up'])),fn($v)=>filled($v)))
            throw ValidationException::withMessages(['conduct'=>'Preencha pelo menos um campo antes de salvar.']);
        return $data;
    }

    public static function save(Patient $patient, User $actor, int $appointment, array $input): void
    {
        $work=self::context($patient,$actor,true);
        $data=self::validateFields($input);
        DB::transaction(function()use($patient,$actor,$work,$appointment,$data){
            $open=self::appointments($patient->id,$work)->where('a.professional_user_id',$actor->id)
                ->where('a.status','in_progress')->whereNull('a.completed_at')->lockForUpdate()->get(['a.id']);
            abort_unless($open->count()===1 && (int)$open->first()->id===$appointment,403,'Atendimento indisponível para edição.');
            $row=DB::table('appointment_outcomes')->where('appointment_id',$appointment)->lockForUpdate()->first();
            if($row)abort_unless((int)$row->author_id===(int)$actor->id && (int)$row->role_id===(int)$work->role_id
                && (int)$row->patient_id===(int)$patient->id && (int)$row->network_id===(int)$work->network_id
                && (int)$row->unit_id===(int)$work->unit_id,403);
            self::guardRevision($row,(int)$data['revision']);
            $fields=[];
            foreach(['disposition','conduct','instructions','notes','follow_up','interval_value','interval_unit'] as $key)
                $fields[$key]=$data[$key]??null;
            $fields+=['status'=>$data['action'],'revision'=>(int)$data['revision']+1,
                'finalized_at'=>$data['action']==='final'?now():null,'updated_at'=>now()];
            if(!$row){
                DB::table('appointment_outcomes')->insert($fields+['appointment_id'=>$appointment,
                    'patient_id'=>$patient->id,'network_id'=>$work->network_id,'unit_id'=>$work->unit_id,
                    'author_id'=>$actor->id,'role_id'=>$work->role_id,'created_at'=>now()]);
            }else{
                $changed=DB::table('appointment_outcomes')->where('id',$row->id)
                    ->where('status','draft')->where('revision',$row->revision)->update($fields);
                abort_unless($changed===1,409,'Desfecho alterado em outra janela.');
            }
        });
    }

    public static function guardRevision(?object $row,int $revision): void
    {
        abort_if(($row && $row->status!=='draft') || (int)($row->revision??0)!==$revision,409,
            'O registro já foi concluído ou alterado. Atualize o prontuário.');
    }
}
