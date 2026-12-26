<?php
namespace App\Http\Controllers;
use App\Services\{PharmacyOperations as Ops,PharmacyMedication,PharmacyApprovalQueue};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PharmacyOperationsController extends Controller{
    public function index(Request $r,string $section){
        $u=$r->user();$c=Ops::context($u,$section);
        $q=$r->validate(['q'=>'nullable|string|max:120','status'=>'nullable|in:pending,approved,authorized,received,ordered,in_transit,completed,rejected,counted,quarantine','review_tab'=>'nullable|in:pending,returned,history']);
        $search=trim($q['q']??'');$status=$q['status']??'';
        $reviewTab=$q['review_tab']??'pending';
        $medQueue=null;
        if($section==='aprovacoes'&&PharmacyApprovalQueue::available($u)
            &&($reviewTab!=='history'||PharmacyApprovalQueue::maySeeHistory($u))){
            $medQueue=PharmacyApprovalQueue::medications($u,$reviewTab,$search);
        }
        $kindMap=['estoque'=>['issue'],'recebimentos'=>['receipt','transfer'],'reposicao'=>['replenish'],'compras'=>['purchase'],'transferencias'=>['transfer'],'dispensacao'=>['dispense','return'],'inventario'=>['inventory','adjust'],'kits'=>['kit','kit_issue']];
        $reviewPerm=['receipt'=>'entries.validate','replenish'=>'replenishment.manage','purchase'=>'purchases.request','transfer'=>'transfers.approve','dispense'=>'dispensing.execute','inventory'=>'inventory.approve','adjust'=>'adjustments.approve','kit'=>'kits.validate'];
        $kinds=$kindMap[$section]??array_keys(array_filter($reviewPerm,fn($perm)=>Ops::allow($u,$perm)));
        $query=DB::table('pharmacy_operations as o')->where('o.network_id',$c->network_id)
            ->where(fn($s)=>$s->where('o.unit_id',$c->unit_id)->orWhere(fn($x)=>$x->where('o.destination_unit_id',$c->unit_id)->where('o.kind','transfer')->whereIn('o.status',['in_transit','completed'])));
        if($section!=='relatorios')$query->whereIn('o.kind',$kinds);
        if(!Ops::allow($u,'dispensing.view'))$query->whereNotIn('o.kind',['dispense','return']);
        if($section==='aprovacoes'){
            if($reviewTab==='pending')$query->where(fn($p)=>$p->where('o.status','pending')->orWhere(fn($t)=>$t->where('o.status','in_transit')->where('o.destination_unit_id',$c->unit_id)));
            elseif($reviewTab==='history')$query->whereIn('o.status',['approved','authorized','received','ordered','completed','rejected','quarantine']);
            else $query->whereRaw('1 = 0');
        }elseif($status)$query->where('o.status',$status);
        if($search!=='')$query->where(fn($x)=>$x->where('o.payload','like','%'.$search.'%')->orWhere('o.id',ctype_digit($search)?(int)$search:0));
        $rows=$query->leftJoin('users as a','a.id','=','o.actor_id')->leftJoin('users as b','b.id','=','o.reviewer_id')->select('o.*','a.name as actor','b.name as reviewer')->orderByDesc('o.id')->paginate(8,['*'],'page')->withQueryString();
        $links=DB::table('pharmacy_warehouse_links as w')->join('pharmacy_medications as m','m.id','=','w.medication_id')
            ->leftJoin('warehouse_stocks as s',fn($j)=>$j->on('s.warehouse_item_id','=','w.warehouse_item_id')->where('s.unit_id',$c->unit_id))
            ->where('w.network_id',$c->network_id)->orderBy('m.name')->get(['w.*','m.name','m.code','m.status','s.quantity']);
        $lotQuery=DB::table('pharmacy_lots as l')->join('pharmacy_warehouse_links as w','w.id','=','l.link_id')->join('pharmacy_medications as m','m.id','=','w.medication_id')->where('w.network_id',$c->network_id)->where('l.unit_id',$c->unit_id);
        $lots=(clone $lotQuery)->orderBy('l.expires_on')->get(['l.*','m.name','w.unit_label']);
        $stockRows=DB::table('pharmacy_warehouse_links as w')->join('pharmacy_medications as m','m.id','=','w.medication_id')
            ->leftJoin('warehouse_stocks as s',fn($j)=>$j->on('s.warehouse_item_id','=','w.warehouse_item_id')->where('s.unit_id',$c->unit_id))
            ->where('w.network_id',$c->network_id)->when($search!=='',fn($x)=>$x->where(fn($p)=>$p->where('m.name','like','%'.$search.'%')->orWhere('m.code','like','%'.$search.'%')))
            ->select('w.*','m.name','m.code','s.quantity')->orderBy('m.name')->paginate(8,['*'],'stock_page')->withQueryString();
        $lotRows=(clone $lotQuery)->when($search!=='',fn($x)=>$x->where(fn($p)=>$p->where('m.name','like','%'.$search.'%')->orWhere('l.batch','like','%'.$search.'%')))->select('l.*','m.name','w.unit_label')->orderBy('l.expires_on')->paginate(8,['*'],'lot_page')->withQueryString();
        $meds=Ops::allow($u,'stock.parameters.manage')?DB::table('pharmacy_medications')->where('network_id',$c->network_id)->where('status','active')->whereNotNull('validated_by')->whereNotIn('id',$links->pluck('medication_id'))->orderBy('name')->get(['id','name','code']):collect();
        $suppliers=Ops::allow($u,'purchases.request')?DB::table('catalog_reference_entries')->where('network_id',$c->network_id)->where('kind','fornecedores')->where('status','active')->orderBy('name')->get(['id','name']):collect();
        $destinations=Ops::allow($u,'transfers.request')?DB::table('units as u')->join('unit_settings as s','s.unit_id','=','u.id')->where('u.network_id',$c->network_id)->where('u.active',1)->whereNull('u.deleted_at')->where('u.id','!=',$c->unit_id)->where('s.has_pharmacy',1)->orderBy('u.name')->get(['u.id','u.name']):collect();
        $rx=collect();$disp=collect();$legacy=0;
        if($section==='dispensacao'){
            $rxBase=DB::table('medical_prescription_items as i')->join('medical_prescriptions as p','p.id','=','i.medical_prescription_id')->join('patients as pt','pt.id','=','p.patient_id')->where('p.network_id',$c->network_id)->where('p.unit_id',$c->unit_id)->where('p.status','registered');
            $legacy=(clone $rxBase)->whereNull('i.pharmacy_medication_id')->count();
            $rx=(clone $rxBase)->whereNotNull('i.pharmacy_medication_id')->whereNotNull('i.authorized_quantity')->when($search!=='',fn($x)=>$x->where(fn($p)=>$p->where('pt.name','like','%'.$search.'%')->orWhere('i.medication_name','like','%'.$search.'%')->orWhere('p.id',ctype_digit($search)?(int)$search:0)))
                ->orderByDesc('p.id')->limit(100)->get(['i.*','pt.name as patient','p.id as prescription_id','p.prescribed_at']);
            $spent=DB::table('pharmacy_dispensation_items')->whereIn('medical_prescription_item_id',$rx->pluck('id'))->groupBy('medical_prescription_item_id')->selectRaw('medical_prescription_item_id, sum(milli) as used')->pluck('used','medical_prescription_item_id');
            foreach($rx as $x){$x->remaining=max(0,(int)round((float)$x->authorized_quantity*1000)-(int)($spent[$x->id]??0));}
            $disp=DB::table('pharmacy_dispensation_items as d')->join('pharmacy_operations as o','o.id','=','d.operation_id')->where('o.network_id',$c->network_id)->where('o.unit_id',$c->unit_id)->whereColumn('d.returned_milli','<','d.milli')->orderByDesc('d.id')->limit(100)->get(['d.*']);
        }
        $refs=DB::table('pharmacy_operations')->where('network_id',$c->network_id)->where('unit_id',$c->unit_id)
            ->whereIn('kind',['purchase','replenish','kit'])->whereIn('status',['authorized','approved'])->orderByDesc('id')->limit(100)->get();
        $suggestions=[];
        if(in_array($section,['reposicao','relatorios'],true)){
            $params=DB::table('pharmacy_medication_unit_parameters')->where('network_id',$c->network_id)->where('unit_id',$c->unit_id)->whereNotNull('approved')->get()->keyBy('medication_id');
            foreach($links as $w){$p=json_decode($params->get($w->medication_id)?->approved??'{}',true);if(!isset($p['reorder'],$p['maximum']))continue;$usable=$lots->where('link_id',$w->id)->filter(fn($l)=>$l->expires_on>=today()->toDateString())->sum('milli')/1000;
                if($w->quantity===null||abs((float)$w->quantity-$lots->where('link_id',$w->id)->sum('milli')/1000)<0.0001){if($usable<=$p['reorder'])$suggestions[]=['link'=>$w,'available'=>$usable,'suggested'=>max(0,$p['maximum']-$usable)];}
            }
        }
        $actions=array_filter(Ops::ACTIONS,fn($a)=>$a[0]===$section&&Ops::allow($u,$a[1]));
        $events=$section==='relatorios'||$section==='estoque'?DB::table('pharmacy_operation_events as e')->join('users as u','u.id','=','e.actor_id')->where('e.network_id',$c->network_id)->where('e.unit_id',$c->unit_id)->when(!Ops::allow($u,'dispensing.view'),fn($q)=>$q->whereNotIn('e.action',['dispense','dispense_direct','dispense_approve','return']))->orderByDesc('e.id')->select('e.*','u.name as actor')->paginate(8,['*'],'event_page')->withQueryString():null;
        return view('pharmacy.operations.index',compact('u','c','section','rows','search','status','links','lots','stockRows','lotRows','meds','suppliers','destinations','rx','disp','legacy','refs','suggestions','actions','reviewPerm','events','reviewTab','medQueue'));
    }
    public function store(Request $r,string $section,string $action){
        try { Ops::execute($r->user(),$section,$action,$r->all()); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            if(!in_array($e->getStatusCode(),[409,422],true))throw $e;
            return redirect()->route('pharmacy.operations.index',$section)->withInput()->withErrors(['operation'=>$e->getMessage()?:'Operação não permitida no estado atual. Atualize a consulta.']);
        }
        return redirect()->route('pharmacy.operations.index',$section)->with('success','Operação registrada com sucesso.');
    }
}