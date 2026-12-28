<?php

namespace App\Http\Controllers;

use App\Models\{Appointment, Unit, User, Specialty};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceListController extends Controller
{
    private const STATES = [
        'scheduled'=>'Agendado', 'confirmed'=>'Confirmado', 'waiting'=>'Aguardando',
        'in_progress'=>'Em atendimento', 'completed'=>'Finalizado', 'no_show'=>'Ausente', 'cancelled'=>'Cancelado',
    ];
    private const COMMANDS = [
        'checkin'=>['checkin','Registrar chegada'], 'confirm'=>['confirm','Confirmar'],
        'start'=>['start','Iniciar consulta'], 'complete'=>['complete','Finalizar consulta'],
        'no_show'=>['noShow','Registrar ausência'], 'cancel'=>['cancel','Cancelar agendamento'],
    ];

    private function access(Request $r): array
    {
        $actor=$r->user();
        abort_unless($actor && $actor->active,403);
        $global=$actor->isVitallisAdmin();
        $net=$unit=null;
        if (!$global) {
            $ctx=DB::table('user_contexts')->where('user_id',$actor->id)->first();
            $net=(int)$r->session()->get('active_network_id',$ctx?->network_id);
            $unit=(int)$r->session()->get('active_unit_id',$ctx?->unit_id);
            abort_unless($net && $unit && DB::table('role_user as ru')
                ->join('roles as r','r.id','=','ru.role_id')
                ->where('ru.user_id',$actor->id)->where('ru.network_id',$net)
                ->where('ru.active',true)->where('r.active',true)->whereNull('r.deleted_at')
                ->where(fn($q)=>$q->whereNull('ru.unit_id')->orWhere('ru.unit_id',$unit))->exists(),403);
        }
        $can=fn($code)=>$actor->hasPermission($code,$net,$unit);
        abort_unless($can('appointments.view'),403);
        $units=Unit::query()->with('network')->where('active',true)
            ->whereHas('network',fn($q)=>$q->where('active',true))
            ->when(!$global,fn($q)=>$q->whereKey($unit)->where('network_id',$net))
            ->orderBy('name')->get()->keyBy('id');
        if (!$global) abort_if($units->isEmpty(),403);
        $allowed=[];
        foreach(self::COMMANDS as $key=>$cmd) $allowed[$key]=$can('appointments.'.$key);
        $super=$global || $can('medical_records.supervise');
        $mine=!$super && ($allowed['start']||$allowed['complete']) && !$allowed['checkin'] && !$allowed['confirm'];
        $record=$can('patients.view') && $can('medical_records.view');
        $base=Appointment::query()->whereIn('unit_id',$units->keys())
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('units as au')
                ->whereColumn('au.id','appointments.unit_id')->whereColumn('au.network_id','appointments.network_id'))
            ->when(!$global,fn($q)=>$q->where('network_id',$net))
            ->when($mine,fn($q)=>$q->where('professional_user_id',$actor->id));
        $settings=DB::table('unit_settings')->whereIn('unit_id',$units->keys())->get()->keyBy('unit_id');
        return compact('actor','global','units','allowed','super','mine','record','base','settings');
    }

    private function commands(Appointment $a,array $scope,bool $assessed):array
    {
        $rules=$scope['settings']->get($a->unit_id);
        $pending=($rules?->requires_nursing_before_medical || $rules?->requires_nursing_triage) && !$assessed;
        $clinical=$scope['super'] || (int)$a->professional_user_id===(int)$scope['actor']->id;
        $due=in_array($a->status,['scheduled','confirmed'],true);
        $can=[
            'checkin'=>$due && $a->starts_at->isToday(),
            'confirm'=>$a->status==='scheduled',
            'start'=>$clinical && $a->status==='waiting' && !$pending,
            'complete'=>$clinical && $a->status==='in_progress' && (!$rules?->requires_clinical_record_before_completion || $a->has_record),
            'no_show'=>$due && $a->starts_at->lte(now()),
            'cancel'=>$due,
        ];
        $buttons=[];
        foreach($can as $key=>$ok) if($ok && $scope['allowed'][$key]) $buttons[$key]=self::COMMANDS[$key][1];
        return $buttons;
    }

    private function triaged($ids)
    {
        return DB::table('nursing_assessments as n')->join('appointments as a','a.id','=','n.appointment_id')
            ->whereIn('a.id',$ids)->whereColumn('a.network_id','n.network_id')
            ->whereColumn('a.unit_id','n.unit_id')->whereColumn('a.patient_id','n.patient_id')
            ->pluck('a.id')->flip();
    }

    private function withRecord($query)
    {
        return $query->select('appointments.*')->selectSub(function($q){
            $q->from('medical_encounters as m')->selectRaw('COUNT(*)')
                ->whereColumn('m.appointment_id','appointments.id')->whereNull('m.deleted_at')
                ->whereColumn('m.patient_id','appointments.patient_id')->whereColumn('m.network_id','appointments.network_id')->whereColumn('m.unit_id','appointments.unit_id')
                ->where(fn($w)=>$w->whereNotNull('m.assessment')->orWhereNotNull('m.history')
                    ->orWhereExists(fn($e)=>$e->selectRaw('1')->from('clinical_evolutions as ce')->whereColumn('ce.medical_encounter_id','m.id')));
        },'has_record');
    }

    public function index(Request $request)
    {
        $s=$this->access($request);
        $v=$request->validate([
            'dia'=>'nullable|date_format:Y-m-d','unidade'=>'nullable|integer|min:1',
            'profissional'=>'nullable|integer|min:1','especialidade'=>'nullable|integer|min:1',
            'situacao'=>'nullable|in:'.implode(',',array_keys(self::STATES)),
            'busca'=>'nullable|string|max:120','linhas'=>'nullable|integer|min:1|max:30','page'=>'nullable|integer|min:1',
        ]);
        $day=$v['dia']??now()->toDateString();
        $unit=$request->integer('unidade');
        if($unit) abort_unless($s['units']->has($unit),403);
        $query=(clone $s['base'])->when($unit,fn($q)=>$q->where('unit_id',$unit))
            ->whereDate('starts_at',$day);
        // A mesma consulta autorizada da lista limita as opções e valida a combinação.
        $spec=$request->integer('especialidade');
        $pro=$request->integer('profissional');
        $options=$request->header('X-Vitallis-Filtros')==='1';
        $scope=$s['actor']->id.'-'.($s['global']?'global':$s['units']->keys()->first()).'-'.(int)$s['mine'];
        $specs=Specialty::query()->whereIn('id',DB::table('schedules')
            ->whereNull('deleted_at')->whereIn('id',(clone $query)->select('schedule_id'))
            ->select('specialty_id'))->orderBy('name')->get(['id','name']);
        if ($spec) {
            if (!$specs->contains('id',$spec)) {
                if ($options) return response()->json(['error'=>'Especialidade indisponível.'],422);
                return redirect()->route('attendance.index',['dia'=>$day,'unidade'=>$unit?:null])
                    ->with('error','Escolha uma especialidade disponível para a data e a unidade.');
            }
            $query->whereHas('schedule',fn($q)=>$q->where('specialty_id',$spec));
        }
        $pros=collect();
        if ($spec && !$s['mine']) {
            $pros=User::query()->whereIn('id',(clone $query)->select('professional_user_id'))
                ->orderBy('name')->orderBy('id')->get(['id','name']);
        }
        if ($options) {
            $only=static fn($item)=>['id'=>$item->id,'name'=>$item->name];
            return response()->json(['scope'=>$scope,'specialties'=>$specs->map($only)->values(),
                'professionals'=>$pros->map($only)->values()])
                ->header('Cache-Control','private, no-store')->header('Vary','X-Vitallis-Filtros');
        }
        if ($pro) {
            if (!$spec || $s['mine'] || !$pros->contains('id',$pro)) {
                return redirect()->route('attendance.index',array_filter([
                    'dia'=>$day,'unidade'=>$unit,'especialidade'=>$spec,'situacao'=>$v['situacao']??null,
                    'busca'=>$v['busca']??null,
                ]))->with('error','Selecione a especialidade e depois um profissional da lista.');
            }
            $query->where('professional_user_id',$pro);
        }
        if(($term=trim($v['busca']??''))!=='')$query->whereHas('patient',fn($q)=>$q->where(fn($x)=>$x->where('name','like',"%$term%")->orWhere('social_name','like',"%$term%")));
        $counts=(clone $query)->selectRaw('status, count(*) as qty')->groupBy('status')->pluck('qty','status');
        $state=$v['situacao']??'';
        if($state!=='')$query->where('status',$state);
        $per=(int)($v['linhas']??6);
        $total=$state===''?$counts->sum():$counts->get($state,0);
        $page=min(max(1,(int)ceil($total/$per)),max(1,$request->integer('page',1)));
        $rows=$this->withRecord($query)->with(['patient:id,name,social_name,active','professional:id,name','schedule.specialtyRelation','schedule.serviceLocation'])
            ->orderBy('starts_at')->orderBy('id')->paginate($per,['*'],'page',$page)->withQueryString();
        $nursing=$this->triaged($rows->getCollection()->pluck('id'));
        $actions=[];$pending=[];
        foreach($rows as $a){
            $ok=$nursing->has($a->id);
            $rule=$s['settings']->get($a->unit_id);
            $pending[$a->id]=$a->status==='waiting' && !$ok && ($rule?->requires_nursing_before_medical || $rule?->requires_nursing_triage);
            $actions[$a->id]=$this->commands($a,$s,$ok);
        }
        $labels=self::STATES;
        $data=compact('nursing','rows','actions','counts','state','labels','day','pending','pros','specs','s');
        return response()->view($request->header('X-Vitallis-Lista')==='1'?'attendance.board':'attendance.index',$data)
            ->header('Cache-Control','private, no-store')->header('Vary','X-Vitallis-Lista, X-Vitallis-Filtros');
    }

    public function execute(Request $request,int $id,string $operation)
    {
        abort_unless(isset(self::COMMANDS[$operation]),404);
        return DB::transaction(function()use($request,$id,$operation){
            $s=$this->access($request);
            abort_unless($s['allowed'][$operation],403);
            $a=$this->withRecord(clone $s['base'])->whereKey($id)->lockForUpdate()->firstOrFail();
            $allowed=$this->commands($a,$s,$this->triaged([$id])->has($id));
            if(!isset($allowed[$operation]) || $request->input('versao')!==$a->status ||
                $request->input('horario')!==$a->getRawOriginal('starts_at') ||
                $request->integer('unidade')!==(int)$a->unit_id || $request->integer('paciente')!==(int)$a->patient_id){
                return back()->with('error','O atendimento ou a autorização mudou. Atualize a lista antes de continuar.');
            }
            // Contexto isolado para a chamada da agenda, inclusive para o administrador global.
            $local=clone $request;
            $session=clone $request->session();
            $session->put(['active_network_id'=>(int)$a->network_id,'active_unit_id'=>(int)$a->unit_id]);
            $local->setLaravelSession($session);
            $method=self::COMMANDS[$operation][0];
            return app(AppointmentController::class)->$method($local,$a);
        },3);
    }
}
