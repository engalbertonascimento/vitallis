<?php
namespace App\Http\Controllers;
use App\Services\PharmacyMedication as Med;
use Illuminate\Http\Request;
final class PharmacyMedicationController extends Controller {
    public function index(Request $r) {
        $ctx=Med::scope($r->user());
        $filters=$r->validate(['q'=>'nullable|string|max:180','status'=>'nullable|in:draft,submitted,active,inactive','per_page'=>'nullable|integer|in:4,6,8,12,16']);
        $rows=Med::listing($r->user(),$filters['q']??'',$filters['status']??'',(int)($filters['per_page']??6));
        return view('pharmacy.medications.index',compact('ctx','filters','rows'));
    }
    public function create(Request $r) {
        $ctx=Med::scope($r->user());abort_unless(Med::canCreate($r->user()),403);
        $row=null;$tab='identificacao';$editable=true;$data=[];$options=Med::options($r->user());$events=null;
        return view('pharmacy.medications.form',compact('ctx','row','tab','editable','data','options','events'));
    }
    public function show(Request $r,int $medication) {
        $ctx=Med::scope($r->user());$row=Med::get($r->user(),$medication);
        $available=array_filter(Med::TABS,fn($label,$key)=>Med::canViewTab($r->user(),$key),ARRAY_FILTER_USE_BOTH);
        abort_unless($available,403,'Nenhuma aba do medicamento está autorizada.');
        $tab=$r->query('tab',array_key_first($available));abort_unless(is_string($tab)&&isset(Med::TABS[$tab]),404);
        abort_unless(isset($available[$tab]),403);
        $editable=Med::canEdit($r->user(),$row,$tab);
        $data=Med::editorDetails($r->user(),$row);$options=Med::options($r->user(),$row->id);
        $events=isset($available['historico'])?Med::history($r->user(),$row->id):null;
        return view('pharmacy.medications.form',compact('ctx','row','tab','editable','data','options','events'));
    }
    public function store(Request $r) {
        if($r->has('joint'))return $this->joint($r,null);
        $id=Med::create($r->user(),$r->all());
        return redirect()->route('pharmacy.medications.show',$id)->with('success','Rascunho criado. Complete as demais abas.');
    }
    public function update(Request $r,int $medication,string $tab) {
        if($tab==='conjunto')return $this->joint($r,$medication);
        $v=$r->validate(['version'=>'required|integer|min:1']);
        $changed=Med::save($r->user(),$medication,(int)$v['version'],$tab,$r->all());
        if(!$changed)return redirect()->route('pharmacy.medications.show',[$medication,'tab'=>$tab])->withErrors(['changes'=>'Nenhuma alteração foi identificada.']);
        return redirect()->route('pharmacy.medications.show',[$medication,'tab'=>$tab])->with('success','Alterações salvas.');
    }
    private function joint(Request $r,?int $id) {
        $v=$r->validate(['context_key'=>'required|string|max:120','version'=>'required|integer|min:0','stock_version'=>'required|integer|min:0','intent'=>'required|in:save,submit,validate','sections'=>'nullable|array','sections.*'=>'array','changed'=>'nullable|array','changed.*'=>'in:1','active_tab'=>'nullable|string|max:30']);
        try {
            $id=Med::saveTogether($r->user(),$id,(int)$v['version'],(int)$v['stock_version'],$v['context_key'],$v['intent'],$v['sections']??[],$v['changed']??[]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if($id!==null&&array_keys($e->errors())===['changes']){
                $params=['medication'=>$id];
                if($r->input('from')==='approvals')$params['from']='approvals';
                return redirect()->route('pharmacy.medications.show',$params)->withErrors($e->errors());
            }
            throw $e;
        }
        $current=Med::get($r->user(),$id);
        $message=match($v['intent']){'submit'=>'Enviado para validação.','validate'=>'Medicamento validado e ativado.',default=>($current->status==='active'&&($current->revision_status??null)==='draft'?'Alterações salvas. A revisão técnica ainda não foi publicada.':'Alterações salvas.')};
        if($r->input('from')==='approvals'&&\App\Services\PharmacyApprovalQueue::available($r->user())){
            if(in_array($v['intent'],['submit','validate'],true))return redirect()->route('pharmacy.operations.index','aprovacoes')->with('success',$message);
            return redirect()->route('pharmacy.medications.show',['medication'=>$id,'from'=>'approvals'])->with('success',$message);
        }
        return redirect()->route('pharmacy.medications.show',$id)->with('success',$message);
    }
    public function transition(Request $r,int $medication) {
        $v=$r->validate(['version'=>'required|integer|min:1','target'=>'required|in:draft,submitted,active,inactive','reason'=>'nullable|string|max:1000']);
        Med::transition($r->user(),$medication,(int)$v['version'],$v['target'],$v['reason']??'');
        if($r->input('from')==='approvals'&&Med::canValidate($r->user()))
            return redirect()->route('pharmacy.operations.index','aprovacoes')->with('success','Situação atualizada.');
        return redirect()->route('pharmacy.medications.show',$medication)->with('success','Situação atualizada.');
    }
    public function stock(Request $r,int $medication) {
        $v=$r->validate(['version'=>'required|integer|min:0','operation'=>'required|in:propose,approve,accept']);
        $changed=Med::stock($r->user(),$medication,(int)$v['version'],$v['operation'],$r->all());
        if(!$changed)return redirect()->route('pharmacy.medications.show',[$medication,'tab'=>'estoque'])->withErrors(['changes'=>'Nenhuma alteração foi identificada.']);
        return redirect()->route('pharmacy.medications.show',[$medication,'tab'=>'estoque'])->with('success','Parâmetros da unidade atualizados.');
    }
}
