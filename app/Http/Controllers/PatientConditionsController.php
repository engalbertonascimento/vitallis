<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Services\PatientConditions as Conditions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientConditionsController extends Controller
{
    private function authorizeWrite(Request $request, Patient $patient, string $kind, string $action): object
    {
        abort_unless(in_array($kind,['problem','allergy'],true),404);
        $work = Conditions::scope($patient,$request->user());
        abort_unless(Conditions::canWrite($patient,$request->user(),$work,$kind,$action),403);
        return $work;
    }

    private function data(Request $request, string $kind): array
    {
        $data = $request->validate([
            'label'=>['required','string','max:255'],
            'code'=>['nullable','string','max:20'],
            'onset_date'=>['nullable','date_format:Y-m-d','before_or_equal:today'],
            'notes'=>['nullable','string','max:10000'],
            'status'=>['required',Rule::in($kind==='problem'?['active','monitoring','resolved']:['active'])],
            ...($kind==='allergy'?[
                'category'=>['required',Rule::in(array_keys(Conditions::LABELS['category']))],
                'reaction'=>['nullable','string','max:10000'],
                'severity'=>['required',Rule::in(array_keys(Conditions::LABELS['severity']))],
                'verification'=>['required',Rule::in(array_keys(Conditions::LABELS['verification']))],
            ]:[]),
        ]);
        // Campos exclusivos nunca podem ser gravados por alteracao do formulario.
        return array_merge(array_fill_keys(['code','onset_date','notes','category','reaction','severity','verification'],null),
            $data, $kind==='allergy'?['code'=>null]:[]);
    }

    private function done(Patient $patient)
    {
        return redirect()->route('patients.show',['patient'=>$patient->id,'tab'=>'conditions'])
            ->with('success','Registro clínico salvo.');
    }

    public function store(Request $request, Patient $patient, string $kind)
    {
        $work = $this->authorizeWrite($request,$patient,$kind,'create');
        $data = $this->data($request,$kind);
        DB::transaction(function()use($request,$patient,$kind,$data,$work){
            Patient::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $this->authorizeWrite($request,$patient->fresh(),$kind,'create');
            $id=DB::table('patient_clinical_entries')->insertGetId($data+[
                'patient_id'=>$patient->id,'network_id'=>$work->network_id,'unit_id'=>$work->unit_id,'kind'=>$kind,
                'created_by_user_id'=>$work->user_id,'updated_by_user_id'=>$work->user_id,'version'=>1,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            $row=Conditions::entries($patient,$work)->where('id',$id)->first();
            Conditions::event($work,$id,'created',null,Conditions::snapshot($row));
            if ($kind==='allergy') Conditions::review($patient,$work,'reported','Registro de alergia incluído.');
        });
        return $this->done($patient);
    }

    private function change(Request $request, Patient $patient, string $kind, int $entry, bool $inactivate)
    {
        $action=$inactivate?'inactivate':'update';
        $work=$this->authorizeWrite($request,$patient,$kind,$action);
        $meta=$request->validate(['version'=>['required','integer','min:1'],'reason'=>['required','string','min:3','max:2000']]);
        $data=$inactivate?['status'=>'inactive']:$this->data($request,$kind);
        DB::transaction(function()use($request,$patient,$kind,$entry,$inactivate,$action,$work,$meta,$data){
            Patient::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $this->authorizeWrite($request,$patient->fresh(),$kind,$action);
            $query=Conditions::entries($patient,$work)->where('id',$entry)->where('kind',$kind);
            $row=(clone $query)->lockForUpdate()->first();
            abort_unless($row,404);
            if ($row->status==='inactive' || (int)$row->version!==(int)$meta['version']) {
                throw ValidationException::withMessages(['version'=>'O registro mudou ou está inativo. Atualize a página antes de continuar.']);
            }
            $next=$data+['version'=>(int)$row->version+1,'updated_by_user_id'=>$work->user_id,'updated_at'=>now()];
            $changed=(clone $query)->where('version',$row->version)->update($next);
            abort_unless($changed===1,409,'Registro atualizado por outro profissional.');
            $after=$query->first();
            Conditions::event($work,$entry,$inactivate?'inactivated':'updated',Conditions::snapshot($row),Conditions::snapshot($after),$meta['reason']);
            if($kind==='allergy') Conditions::review($patient,$work,'reported','Lista de alergias alterada; revisar situação.');
        });
        return $this->done($patient);
    }

    public function update(Request $request, Patient $patient, string $kind, int $entry)
    {
        return $this->change($request,$patient,$kind,$entry,false);
    }

    public function inactivate(Request $request, Patient $patient, string $kind, int $entry)
    {
        return $this->change($request,$patient,$kind,$entry,true);
    }

    public function review(Request $request, Patient $patient)
    {
        $work=$this->authorizeWrite($request,$patient,'allergy','create');
        $data=$request->validate(['status'=>['required',Rule::in(['not_assessed','none_known'])],
            'notes'=>['required','string','min:3','max:2000']]);
        DB::transaction(function()use($request,$patient,$work,$data){
            Patient::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $this->authorizeWrite($request,$patient->fresh(),'allergy','create');
            if($data['status']==='none_known' && Conditions::entries($patient,$work)->where('kind','allergy')->where('status','active')->exists()) {
                throw ValidationException::withMessages(['status'=>'Existem alergias ativas. Revise os registros antes de informar ausência de alergias conhecidas.']);
            }
            Conditions::review($patient,$work,$data['status'],$data['notes']);
        });
        return $this->done($patient);
    }
}
