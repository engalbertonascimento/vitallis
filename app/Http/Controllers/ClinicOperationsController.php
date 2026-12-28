<?php

namespace App\Http\Controllers;

use App\Models\{Appointment,Patient};
use App\Services\{ClinicAgenda,ClinicCash,WorkContext,PatientConditions};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ClinicOperationsController extends Controller
{
    public const TYPES=['attendance'=>'Declaração de comparecimento','certificate'=>'Atestado','referral'=>'Encaminhamento'];
    private function work(Request $request): object
    {
        $w=WorkContext::current($request->user());
        abort_unless($request->user()->active && $w?->network_id && $w->unit_id && $w->role_id,403);
        return $w;
    }
    public function returns(Request $request)
    {
        $work=$this->work($request);
        $rows=ClinicAgenda::returns($work)->orderBy('a.starts_at')->orderBy('a.id')->paginate(15);
        return view('clinic.returns',compact('work','rows'));
    }
    public function cash(Request $request)
    {
        $work=$this->work($request);
        $request->validate(['day'=>['nullable','date_format:Y-m-d','before_or_equal:today']]);
        $day=$request->input('day')?:today()->toDateString();
        $today=today()->toDateString();
        $all=DB::table('clinic_cash_entries')->where('unit_id',$work->unit_id);
        $query=(clone $all)->where('business_day',$day);
        $last=(int)(clone $query)->max('id');
        $query->where('id','<=',$last);
        $closed=(clone $query)->where('kind','close')->exists();
        $totals=(clone $query)->whereNotNull('method')->groupBy('method')->selectRaw('method,sum(cents) as total')->pluck('total','method');
        $entries=(clone $query)->orderByDesc('id')->paginate(20)->withQueryString();
        $reversed=(clone $all)->whereIn('reversal_of',collect($entries->items())->pluck('id'))->pluck('reversal_of');
        $open=!(clone $all)->where('business_day',$today)->where('kind','close')->exists();
        $appointments=Appointment::query()->with('patient:id,name')->where('unit_id',$work->unit_id)
            ->where('network_id',$work->network_id)->whereDate('starts_at',$day)
            ->whereHas('patient.networks',fn($q)=>$q->where('networks.id',$work->network_id)->where('patient_network.active',1))
            ->whereIn('status',['waiting','in_progress','completed'])->orderBy('starts_at')->get();
        return view('clinic.cash',compact('work','day','today','last','closed','entries','totals','reversed','open','appointments'));
    }
    public function postCash(Request $request)
    {
        $work=$this->work($request);
        $data=$request->validate(['unit_id'=>'required|integer','day'=>'required|date_format:Y-m-d','token'=>'required|uuid',
            'action'=>'required|in:receive,reverse,close','amount'=>'required_if:action,receive|string|max:10',
            'method'=>['required_if:action,receive',Rule::in(array_keys(ClinicCash::METHODS))],
            'appointment_id'=>'required_if:action,receive|integer','entry'=>'required_if:action,reverse|integer',
            'reason'=>'required_if:action,reverse|string|min:3|max:255','last'=>'required_if:action,close|integer|min:0']);
        ClinicCash::post($work,$request->user(),$data);
        return redirect()->route('clinic.cash')->with('success','Operação registrada no caixa de hoje.');
    }
    public static function registrations(int $user)
    {
        return DB::table('professional_registrations')->where('user_id',$user)
            ->where('active',true)->whereNull('deleted_at')
            ->where(fn($q)=>$q->whereNull('issued_at')->orWhereDate('issued_at','<=',today()))
            ->where(fn($q)=>$q->whereNull('expires_at')->orWhereDate('expires_at','>=',today()));
    }

    public function issue(Request $request,Patient $patient)
    {
        $w=$this->work($request);
        $user=$request->user();
        abort_unless($patient->active && PatientConditions::scope($patient,$user),403);
        $data=$request->validate(['appointment_id'=>'required|integer','kind'=>['required',Rule::in(array_keys(self::TYPES))],
            'registration_id'=>'required|integer|min:1','body'=>'required|string|max:6000','token'=>'required|uuid']);
        $id=DB::transaction(function()use($data,$w,$patient,$user){
            $registration=self::registrations($user->id)->where('id',$data['registration_id'])->lockForUpdate()->first();
            if(!$registration)ClinicAgenda::fail('registration_id','Escolha um registro profissional ativo e válido no seu cadastro.');
            unset($data['registration_id']);
            $data['registration']=$registration->council.' / '.$registration->registration_state.' · '.$registration->registration_number;
            Appointment::query()->whereKey($data['appointment_id'])->where('patient_id',$patient->id)
                ->where('unit_id',$w->unit_id)->where('network_id',$w->network_id)->where('professional_user_id',$user->id)
                ->where('status','in_progress')->lockForUpdate()->firstOrFail();
            if(DB::table('clinic_documents')->where('token',$data['token'])->exists())
                ClinicAgenda::fail('token','Documento já registrado. Consulte o histórico.');
            return DB::table('clinic_documents')->insertGetId($data+['unit_id'=>$w->unit_id,'network_id'=>$w->network_id,
                'patient_id'=>$patient->id,'author_id'=>$user->id,'role_id'=>$w->role_id,'patient_name'=>$patient->name,
                'author_name'=>$user->name,'unit_name'=>$w->unit_name,'created_at'=>now(),'updated_at'=>now()]);
        });
        return redirect()->route('patients.show',['patient'=>$patient,'tab'=>'documents'])->with('success',"Documento #$id registrado. Confira o texto e imprima para assinatura.");
    }
    public function printDocument(Request $request,Patient $patient,int $document)
    {
        $w=$this->work($request);
        abort_unless(PatientConditions::scope($patient,$request->user()),403);
        $doc=DB::table('clinic_documents')->where('id',$document)->where('unit_id',$w->unit_id)
            ->where('network_id',$w->network_id)->where('patient_id',$patient->id)->first();
        abort_unless($doc,404);
        return view('clinic.print',compact('doc'));
    }
}
