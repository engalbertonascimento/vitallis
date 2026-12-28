<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\{DB,Validator,Schema};
use Illuminate\Validation\ValidationException;

final class PharmacyOperations
{
    public const PAGES=[
        'estoque'=>['Estoque e lotes',['stock.view','lots.view','movements.view']],
        'recebimentos'=>['Recebimentos',['stock.view','entries.create','entries.validate']],
        'reposicao'=>['Reposição',['replenishment.view']],
        'compras'=>['Compras',['purchases.view']],
        'transferencias'=>['Transferências',['transfers.view']],
        'dispensacao'=>['Dispensação e devoluções',['dispensing.view']],
        'inventario'=>['Inventário e ajustes',['inventory.view','adjustments.view']],
        'kits'=>['Kits',['kits.view']],
        'aprovacoes'=>['Aprovações',['entries.validate','inventory.approve','adjustments.approve','transfers.approve','replenishment.manage','purchases.request','kits.validate','dispensing.execute']],
        'relatorios'=>['Relatórios',['reports.operational','reports.management']],
    ];
    public const ACTIONS=[
        'link'=>['estoque','stock.parameters.manage'],
        'reconcile'=>['estoque','stock.parameters.manage'],
        'receipt'=>['recebimentos','entries.create'],
        'receipt_approve'=>['recebimentos','entries.validate'],
        'replenish'=>['reposicao','replenishment.request'],
        'replenish_approve'=>['reposicao','replenishment.manage'],
        'purchase'=>['compras','purchases.request'],
        'purchase_approve'=>['compras','purchases.request'],
        'transfer'=>['transferencias','transfers.request'],
        'transfer_approve'=>['transferencias','transfers.approve'],
        'transfer_receive'=>['transferencias','entries.validate'],
        'dispense'=>['dispensacao','dispensing.assist'],
        'dispense_direct'=>['dispensacao','dispensing.execute'],
        'dispense_approve'=>['dispensacao','dispensing.execute'],
        'return'=>['dispensacao','dispensing.execute'],
        'inventory'=>['inventario','inventory.count'],
        'inventory_submit'=>['inventario','inventory.submit'],
        'inventory_approve'=>['inventario','inventory.approve'],
        'adjust'=>['inventario','adjustments.request'],
        'adjust_approve'=>['inventario','adjustments.approve'],
        'kit'=>['kits','kits.assemble'],
        'kit_approve'=>['kits','kits.validate'],
        'kit_issue'=>['kits','kits.assemble'],
        'issue'=>['estoque','movements.create'],
        'reject'=>['aprovacoes','entries.validate'],
    ];
    public const LABELS=[
        'link'=>'Vincular ao estoque','reconcile'=>'Identificar saldo anterior por lote','receipt'=>'Registrar entrada para conferência','receipt_approve'=>'Conferir e efetivar entrada',
        'replenish'=>'Solicitar reposição','replenish_approve'=>'Aprovar reposição','purchase'=>'Solicitar compra','purchase_approve'=>'Autorizar pedido de compra',
        'transfer'=>'Solicitar transferência','transfer_approve'=>'Autorizar e expedir','transfer_receive'=>'Conferir recebimento da transferência',
        'dispense'=>'Preparar dispensação','dispense_direct'=>'Validar e dispensar','dispense_approve'=>'Validar e efetivar dispensação','return'=>'Registrar devolução em quarentena',
        'inventory'=>'Registrar contagem por lote','inventory_submit'=>'Enviar contagem','inventory_approve'=>'Aprovar e ajustar saldo','adjust'=>'Solicitar ajuste por lote','adjust_approve'=>'Aprovar ajuste',
        'kit'=>'Cadastrar composição de kit','kit_approve'=>'Validar composição','kit_issue'=>'Montar e entregar kit','issue'=>'Saída não assistencial','reject'=>'Rejeitar solicitação',
    ];
    public static function allow(User $u,string $slug):bool{return PharmacyAccess::allows($u,'pharmacy.view')&&PharmacyAccess::allows($u,'pharmacy.'.$slug);}
    public static function visible(User $u):array{
        if(!Schema::hasTable('pharmacy_operations'))return [];
        return array_filter(self::PAGES,fn($p,$page)=>self::pageAllowed($u,$page),ARRAY_FILTER_USE_BOTH);
    }
    private static function pageAllowed(User $u,string $page):bool{
        return isset(self::PAGES[$page])&&(collect(self::PAGES[$page][1])->contains(fn($s)=>self::allow($u,$s))
            ||($page==='aprovacoes'&&PharmacyApprovalQueue::available($u)));
    }
    public static function context(User $u,string $page):object{
        abort_unless(self::pageAllowed($u,$page),403);
        $c=WorkContext::current($u);abort_unless($c&&$c->unit_id&&$c->network_id,403);return $c;
    }
    public static function mutex():void{
        // Escreve antes de ler: serializa toda movimentação no SQLite e bloqueia a linha em bancos concorrentes.
        abort_unless(DB::table('pharmacy_operational_lock')->where('id',1)->increment('revision')===1,409,'Controle de concorrência indisponível.');
    }
    private static function fail(string $field,string $message):never{throw ValidationException::withMessages([$field=>$message]);}
    public static function milli(mixed $v,bool $zero=false):int{
        if(!is_scalar($v)||!preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D',(string)$v))self::fail('quantity','Informe quantidade com até três casas decimais.');
        [$a,$b]=array_pad(explode('.',(string)$v),2,'');
        $n=(int)$a*1000+(int)str_pad($b,3,'0');
        if(!$zero&&$n===0)self::fail('quantity','Informe quantidade maior que zero.');
        return $n;
    }
    public static function decimal(int $n):string{return sprintf('%d.%03d',intdiv($n,1000),$n%1000);}
    private static function dbMilli(mixed $v):int{return (int)round((float)$v*1000);}
    private static function json(array $v):string{return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
    public static function data(object $row):array{return json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);}
    private static function med(object $c,int $id,bool $active=true):object{
        $q=DB::table('pharmacy_medications')->where('network_id',$c->network_id)->where('id',$id);
        if(!app()->environment('local','testing'))$q->where('code','not like','VTDEMO-F01-%')->where('name','not like','[DEMO]%');
        if($active)$q->where('status','active')->whereNotNull('validated_by');
        $r=$q->first();abort_unless($r,404,'Medicamento indisponível.');return $r;
    }
    private static function measure(object $c,object $m):object{
        $r=DB::table('catalog_reference_entries')->where('id',$m->measure_id)->where('network_id',$c->network_id)->where('kind','unidades-de-medida')->where('status','active')->first();
        abort_unless($r,422,'Unidade de medida não validada.');
        return $r;
    }
    public static function prescriptionOptions(int $network,int $unit){
        if(!DB::table('unit_settings as s')->join('units as u','u.id','=','s.unit_id')->where('s.unit_id',$unit)->where('u.network_id',$network)->where('u.active',1)->whereNull('u.deleted_at')->where('s.has_pharmacy',1)->where('s.has_medication_dispensing',1)->exists())return collect();
        return DB::table('pharmacy_medications as m')->join('catalog_reference_entries as r','r.id','=','m.measure_id')
            ->where('m.network_id',$network)->where('r.network_id',$network)->where('r.kind','unidades-de-medida')->where('r.status','active')
            ->where('m.status','active')->whereNotNull('m.validated_by')
            // A carga de homologação nunca pode alimentar prescrições fora do ambiente local/teste.
            ->when(!app()->environment('local','testing'),fn($q)=>$q->where('m.code','not like','VTDEMO-F01-%')->where('m.name','not like','[DEMO]%'))
            ->orderBy('m.name')
            ->get(['m.id','m.name','m.presentation','m.configuration','r.code as measure_code','r.name as measure_name'])
            ->filter(fn($m)=>(bool)(json_decode($m->configuration??'{}',true)['prescribable']??false))->values();
    }
    public static function normalizePrescription(array $item,int $network,int $unit):array{
        $id=(int)($item['pharmacy_medication_id']??0);$qty=$item['authorized_quantity']??null;
        if(!$id){if($qty!==null&&$qty!=='')self::fail('authorized_quantity','Selecione o medicamento para autorizar dispensação.');unset($item['pharmacy_medication_id'],$item['authorized_quantity']);return $item;}
        $m=self::prescriptionOptions($network,$unit)->firstWhere('id',$id);
        abort_unless($m,422,'Medicamento indisponível para prescrição nesta unidade.');
        $item['pharmacy_medication_id']=$id;$item['medication_name']=$m->name;$item['presentation']=$m->presentation;
        $item['authorized_quantity']=self::decimal(self::milli($qty));
        $item['authorized_unit']=$m->measure_code?:$m->measure_name;
        abort_unless(mb_strlen($item['authorized_unit'])<=30,422,'Unidade de estoque inválida.');
        return $item;
    }
    private static function link(object $c,int $id):object{
        $r=DB::table('pharmacy_warehouse_links')->where('id',$id)->where('network_id',$c->network_id)->first();abort_unless($r,404);return $r;
    }
    private static function lot(object $c,int $id):object{
        $r=DB::table('pharmacy_lots as l')->join('pharmacy_warehouse_links as w','w.id','=','l.link_id')
            ->where('l.id',$id)->where('l.unit_id',$c->unit_id)->where('w.network_id',$c->network_id)
            ->first(['l.*','w.warehouse_item_id','w.medication_id','w.unit_label']);abort_unless($r,404);return $r;
    }
    private static function stock(object $c,object $link):int{
        return self::dbMilli(DB::table('warehouse_stocks')->where('unit_id',$c->unit_id)->where('warehouse_item_id',$link->warehouse_item_id)->value('quantity')??0);
    }
    private static function lotSum(object $c,object $link):int{
        return (int)DB::table('pharmacy_lots')->where('unit_id',$c->unit_id)->where('link_id',$link->id)->sum('milli');
    }
    private static function balanced(object $c,object $link):void{
        abort_unless(self::stock($c,$link)===self::lotSum($c,$link),409,'Saldo anterior não identificado por lote. Conclua a conciliação antes de movimentar.');
    }
    private static function destination(object $c,int $unit):object{
        $r=DB::table('units as u')->join('unit_settings as s','s.unit_id','=','u.id')->where('u.id',$unit)
            ->where('u.network_id',$c->network_id)->where('u.active',1)->whereNull('u.deleted_at')->where('s.has_pharmacy',1)->first(['u.id']);
        abort_unless($r&&$unit!==(int)$c->unit_id,422,'Unidade de destino inválida.');return (object)['unit_id'=>$unit,'network_id'=>$c->network_id];
    }
    private static function ensureLot(object $c,object $link,string $batch,string $expiry):object{
        DB::table('pharmacy_lots')->insertOrIgnore(['link_id'=>$link->id,'unit_id'=>$c->unit_id,'batch'=>$batch,'expires_on'=>$expiry,'milli'=>0,'created_at'=>now(),'updated_at'=>now()]);
        return DB::table('pharmacy_lots')->where('link_id',$link->id)->where('unit_id',$c->unit_id)->where('batch',$batch)->where('expires_on',$expiry)->first();
    }
    private static function movement(User $u,object $c,object $link,object $lot,int $delta,string $reason,bool $allowExpired=false):void{
        self::balanced($c,$link);
        abort_unless((int)$lot->unit_id===(int)$c->unit_id&&(int)$lot->link_id===(int)$link->id,403);
        if($delta<0&&!$allowExpired)abort_if($lot->expires_on<today()->toDateString(),422,'Lote vencido: retirada assistencial bloqueada.');
        if($delta>0&&!$allowExpired)abort_if($lot->expires_on<today()->toDateString(),422,'Lote vencido: entrada bloqueada.');
        $next=(int)$lot->milli+$delta;$stock=self::stock($c,$link)+$delta;
        abort_unless($next>=0&&$stock>=0&&$stock<=999999999999,422,'Saldo insuficiente ou limite excedido.');
        abort_unless(DB::table('pharmacy_lots')->where('id',$lot->id)->where('version',$lot->version)->update(['milli'=>$next,'version'=>$lot->version+1,'updated_at'=>now()])===1,409,'Lote modificado. Atualize a página.');
        DB::table('warehouse_stocks')->insertOrIgnore(['unit_id'=>$c->unit_id,'warehouse_item_id'=>$link->warehouse_item_id,'quantity'=>0,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('warehouse_stocks')->where('unit_id',$c->unit_id)->where('warehouse_item_id',$link->warehouse_item_id)->update(['quantity'=>self::decimal($stock),'updated_at'=>now()]);
        DB::table('warehouse_movements')->insert(['unit_id'=>$c->unit_id,'warehouse_item_id'=>$link->warehouse_item_id,'user_id'=>$u->id,
            'movement_type'=>$delta>0?'entry':'exit','quantity'=>self::decimal(abs($delta)),'batch_number'=>$lot->batch,'expiration_date'=>$lot->expires_on,
            'reason'=>$reason,'created_at'=>now(),'updated_at'=>now()]);
        self::balanced($c,$link);
    }
    private static function make(User $u,object $c,string $kind,array $p,string $status='pending',?int $dest=null):int{
        return DB::table('pharmacy_operations')->insertGetId(['network_id'=>$c->network_id,'unit_id'=>$c->unit_id,'destination_unit_id'=>$dest,
            'kind'=>$kind,'status'=>$status,'payload'=>self::json($p),'actor_id'=>$u->id,'created_at'=>now(),'updated_at'=>now()]);
    }
    private static function op(object $c,int $id,string $kind,bool $incoming=false):object{
        $q=DB::table('pharmacy_operations')->where('id',$id)->where('network_id',$c->network_id)->where('kind',$kind);
        $q->where($incoming?'destination_unit_id':'unit_id',$c->unit_id);
        $r=$q->first();abort_unless($r,404);return $r;
    }
    private static function transition(User $u,object $op,int $version,string $from,string $to,bool $independent=true):void{
        abort_unless($op->status===$from&&(int)$op->version===$version,409,'Solicitação alterada ou situação inválida.');
        if($independent)abort_if((int)$op->actor_id===(int)$u->id,403,'A conferência deve ser independente.');
        abort_unless(DB::table('pharmacy_operations')->where('id',$op->id)->where('version',$version)->where('status',$from)
            ->update(['status'=>$to,'version'=>$version+1,'reviewer_id'=>$u->id,'updated_at'=>now()])===1,409);
    }
    private static function crf(User $u):void{
        abort_unless(DB::table('professional_registrations')->where('user_id',$u->id)->whereRaw("upper(trim(council)) = 'CRF'")->where('active',1)
            ->whereNull('deleted_at')->whereRaw('length(trim(registration_number)) > 0')->whereRaw('length(trim(registration_state)) = 2')
            ->where(fn($q)=>$q->whereNull('issued_at')->orWhereDate('issued_at','<=',today()))
            ->where(fn($q)=>$q->whereNull('expires_at')->orWhereDate('expires_at','>=',today()))->exists(),403,'Registro farmacêutico local ativo obrigatório.');
    }
    private static function rx(object $c,int $id):object{
        $r=DB::table('medical_prescription_items as i')->join('medical_prescriptions as p','p.id','=','i.medical_prescription_id')
            ->where('i.id',$id)->where('p.network_id',$c->network_id)->where('p.unit_id',$c->unit_id)->where('p.status','registered')
            ->first(['i.*','p.patient_id','p.id as prescription_id']);abort_unless($r,404);abort_unless($r->pharmacy_medication_id&&$r->authorized_quantity&&$r->authorized_unit,422,'Prescrição sem autorização quantitativa estruturada.');return $r;
    }
    private static function dispense(User $u,object $c,int $opId,array $p):void{
        self::crf($u);$r=self::rx($c,(int)$p['rx_id']);$lot=self::lot($c,(int)$p['lot_id']);$link=self::link($c,$lot->link_id);
        self::med($c,(int)$r->pharmacy_medication_id);
        abort_unless((int)$lot->medication_id===(int)$r->pharmacy_medication_id&&$r->authorized_unit===$link->unit_label,422,'Medicamento ou unidade não corresponde à prescrição.');
        $spent=(int)DB::table('pharmacy_dispensation_items')->where('medical_prescription_item_id',$r->id)->sum('milli');
        abort_unless($spent+(int)$p['milli']<=self::dbMilli($r->authorized_quantity),422,'Quantidade supera o autorizado.');
        self::movement($u,$c,$link,$lot,-(int)$p['milli'],'Dispensação #'.$opId.' - prescrição #'.$r->prescription_id);
        DB::table('pharmacy_dispensation_items')->insert(['operation_id'=>$opId,'medical_prescription_item_id'=>$r->id,'lot_id'=>$lot->id,'milli'=>$p['milli'],'created_at'=>now(),'updated_at'=>now()]);
    }
    private static function dataFor(string $action,array $input):array{
        $rules=['request_key'=>'required|uuid','context_key'=>'required|string|max:120','reason'=>'required|string|max:1000'];
        $id='required|integer|min:1';$qty='required|string|max:20';
        $r=match($action){
            'link'=>['medication_id'=>$id,'warehouse_item_id'=>'nullable|integer|min:1'],
            'reconcile','receipt'=>['link_id'=>$id,'quantity'=>$qty,'batch'=>'required|string|max:100','expiry'=>'required|date_format:Y-m-d','purchase_id'=>'nullable|integer|min:1'],
            'replenish'=>['link_id'=>$id,'quantity'=>$qty],
            'purchase'=>['link_id'=>$id,'quantity'=>$qty,'supplier_id'=>$id,'replenishment_id'=>'nullable|integer|min:1'],
            'transfer'=>['lot_id'=>$id,'quantity'=>$qty,'destination_unit_id'=>$id],
            'dispense','dispense_direct'=>['rx_id'=>$id,'lot_id'=>$id,'quantity'=>$qty,'checked'=>$action==='dispense_direct'?'accepted':'nullable'],
            'return'=>['dispensation_id'=>$id,'quantity'=>$qty,'checked'=>'accepted'],
            'inventory','adjust'=>['lot_id'=>$id,'quantity'=>$qty],
            'kit'=>['name'=>'required|string|max:120','components'=>'required|array|max:8','components.*.link_id'=>'nullable|integer|min:1','components.*.quantity'=>'nullable|string|max:20'],
            'kit_issue'=>['operation_id'=>$id,'version'=>$id,'quantity'=>$qty],
            'issue'=>['lot_id'=>$id,'quantity'=>$qty],
            'dispense_approve'=>['operation_id'=>$id,'version'=>$id,'checked'=>'accepted'],
            'reject'=>['operation_id'=>$id,'version'=>$id,'kind'=>'required|string|max:30'],
            default=>['operation_id'=>$id,'version'=>$id],
        };
        return Validator::make($input,$rules+$r)->validate();
    }
    public static function execute(User $u,string $page,string $action,array $input):int{
        $c=self::context($u,$page);abort_unless(isset(self::ACTIONS[$action]),404);
        [$actionPage,$perm]=self::ACTIONS[$action];
        abort_unless($page===$actionPage||$page==='aprovacoes',403);
        if($action!=='reject')abort_unless(self::allow($u,$perm),403);
        if(in_array($action,['dispense','dispense_direct','dispense_approve','return'],true))abort_unless(self::allow($u,'dispensing.view'),403);
        $v=self::dataFor($action,$input);
        abort_unless(hash_equals(PharmacyMedication::contextKey($c),$v['context_key']),409,'Contexto alterado.');
        return DB::transaction(function()use($u,$c,$action,$v){
            self::mutex();
            abort_unless(hash_equals(PharmacyMedication::contextKey(WorkContext::current($u)), $v['context_key']),409);
            $prior=DB::table('pharmacy_operation_events')->where('request_key',$v['request_key'])->first();
            if($prior){abort_unless((int)$prior->actor_id===(int)$u->id&&(int)$prior->unit_id===(int)$c->unit_id&&(int)$prior->network_id===(int)$c->network_id&&$prior->action===$action,409);return (int)($prior->operation_id??0);}
            $p=['reason'=>$v['reason']];$n=isset($v['quantity'])?self::milli($v['quantity'],in_array($action,['inventory','adjust'],true)):0;$opId=null;
            if($action==='link'){
                $m=self::med($c,(int)$v['medication_id']);$measure=self::measure($c,$m);$label=$measure->code?:$measure->name;
                abort_unless(mb_strlen($label)<=30,422,'Sigla de unidade superior a 30 caracteres.');
                abort_if(DB::table('pharmacy_warehouse_links')->where('medication_id',$m->id)->exists(),422,'Medicamento já vinculado.');
                if(!empty($v['warehouse_item_id'])){
                    $item=DB::table('warehouse_items')->where('id',$v['warehouse_item_id'])->where('active',1)->first();abort_unless($item,404);
                    abort_unless($item->unit_of_measure===$label,422,'Unidade de medida existente não corresponde.');
                    foreach(['warehouse_stocks','warehouse_movements'] as $table)abort_if(DB::table("$table as x")->join('units as u','u.id','=','x.unit_id')->where('x.warehouse_item_id',$item->id)->where('u.network_id','!=',$c->network_id)->exists(),403,'Material compartilhado com outra rede.');
                    $itemId=$item->id;
                }else{
                    abort_if(DB::table('warehouse_items')->where(fn($q)=>$q->whereRaw('lower(code)=lower(?)',[$m->code])->orWhereRaw('lower(name)=lower(?)',[$m->name]))->exists(),422,'Material semelhante já existe. Informe o ID existente após conferência.');
                    $itemId=DB::table('warehouse_items')->insertGetId(['code'=>'FAR-'.$c->network_id.'-'.$m->id,'name'=>$m->name,'category'=>'Farmácia','unit_of_measure'=>$label,'minimum_stock'=>0,'active'=>1,'created_at'=>now(),'updated_at'=>now()]);
                }
                abort_if(DB::table('pharmacy_warehouse_links')->where('warehouse_item_id',$itemId)->exists(),422,'Material já vinculado.');
                $p+=['link_id'=>DB::table('pharmacy_warehouse_links')->insertGetId(['network_id'=>$c->network_id,'medication_id'=>$m->id,'warehouse_item_id'=>$itemId,'unit_label'=>$label,'actor_id'=>$u->id,'created_at'=>now(),'updated_at'=>now()])];
            }elseif(in_array($action,['reconcile','receipt'],true)){
                $w=self::link($c,(int)$v['link_id']);self::med($c,$w->medication_id);$p+=['link_id'=>$w->id,'milli'=>$n,'batch'=>trim($v['batch']),'expiry'=>$v['expiry'],'purchase_id'=>$v['purchase_id']??null];
                abort_unless($p['batch']!=='',422);
                if($action==='reconcile'){
                    abort_unless(self::stock($c,$w)-self::lotSum($c,$w)>=$n,422,'Quantidade ultrapassa saldo anterior não identificado.');
                    $lot=self::ensureLot($c,$w,$p['batch'],$p['expiry']);
                    DB::table('pharmacy_lots')->where('id',$lot->id)->increment('milli',$n,['version'=>$lot->version+1,'updated_at'=>now()]);
                    $p['lot_id']=$lot->id;
                }else{
                    self::balanced($c,$w);abort_if($p['expiry']<today()->toDateString(),422,'Validade expirada.');
                    if($p['purchase_id']){$purchase=self::op($c,(int)$p['purchase_id'],'purchase');abort_unless($purchase->status==='authorized'&&(int)self::data($purchase)['link_id']===(int)$w->id,422,'Compra não autorizada ou medicamento divergente.');}
                    $opId=self::make($u,$c,'receipt',$p);
                }
            }elseif(in_array($action,['replenish','purchase'],true)){
                $w=self::link($c,(int)$v['link_id']);self::med($c,$w->medication_id);$p+=['link_id'=>$w->id,'milli'=>$n];
                if($action==='purchase'){
                    abort_unless(DB::table('catalog_reference_entries')->where('id',$v['supplier_id'])->where('network_id',$c->network_id)->where('kind','fornecedores')->where('status','active')->exists(),422,'Fornecedor indisponível.');
                    $p+=['supplier_id'=>(int)$v['supplier_id'],'replenishment_id'=>$v['replenishment_id']??null];
                    if($p['replenishment_id']){
                        $r=self::op($c,(int)$p['replenishment_id'],'replenish');
                        abort_unless($r->status==='approved'&&(int)self::data($r)['link_id']===(int)$w->id,422,'Reposição incompatível.');
                        self::transition($u,$r,$r->version,'approved','ordered',false);
                    }
                }$opId=self::make($u,$c,$action,$p);
            }elseif(in_array($action,['transfer','inventory','adjust','issue'],true)){
                $lot=self::lot($c,(int)$v['lot_id']);$w=self::link($c,$lot->link_id);self::balanced($c,$w);
                $p+=['lot_id'=>$lot->id,'link_id'=>$w->id,'milli'=>$n,'lot_version'=>$lot->version,'system_milli'=>$lot->milli];
                if($action==='transfer'){
                    self::destination($c,(int)$v['destination_unit_id']);abort_if($n>$lot->milli||$lot->expires_on<today()->toDateString(),422,'Lote sem saldo disponível ou vencido.');
                    $opId=self::make($u,$c,'transfer',$p,'pending',(int)$v['destination_unit_id']);
                }elseif($action==='issue'){
                    $m=self::med($c,$w->medication_id);
                    $cfg=json_decode($m->configuration??'{}',true);abort_if(!empty($cfg['requires_prescription'])||!empty($cfg['patient_required'])||!empty($cfg['controlled']),422,'Use dispensação vinculada a prescrição para este medicamento.');
                    // Saída operacional não substitui uma dispensação ao paciente.
                    $opId=self::make($u,$c,'issue',$p,'completed');self::movement($u,$c,$w,$lot,-$n,'Saída operacional #'.$opId.' - '.$p['reason']);
                }else{$opId=self::make($u,$c,$action,$p,$action==='inventory'?'counted':'pending');}
            }elseif(in_array($action,['dispense','dispense_direct'],true)){
                $rx=self::rx($c,(int)$v['rx_id']);$lot=self::lot($c,(int)$v['lot_id']);$w=self::link($c,$lot->link_id);self::balanced($c,$w);
                abort_unless((int)$rx->pharmacy_medication_id===(int)$lot->medication_id&&$rx->authorized_unit===$w->unit_label,422,'Lote incompatível.');
                $p+=['rx_id'=>$rx->id,'lot_id'=>$lot->id,'milli'=>$n];$opId=self::make($u,$c,'dispense',$p,$action==='dispense_direct'?'completed':'pending');
                if($action==='dispense_direct'){self::dispense($u,$c,$opId,$p);}
            }elseif($action==='return'){
                self::crf($u);$d=DB::table('pharmacy_dispensation_items as d')->join('pharmacy_operations as o','o.id','=','d.operation_id')->where('d.id',$v['dispensation_id'])->where('o.network_id',$c->network_id)->where('o.unit_id',$c->unit_id)->first(['d.*']);abort_unless($d,404);
                abort_unless($d->returned_milli+$n<=$d->milli,422,'Devolução maior que a entrega.');
                DB::table('pharmacy_dispensation_items')->where('id',$d->id)->increment('returned_milli',$n,['updated_at'=>now()]);
                $p+=['dispensation_id'=>$d->id,'milli'=>$n];$opId=self::make($u,$c,'return',$p,'quarantine');
                // Nunca reintegrar automaticamente medicamentos devolvidos pelo paciente.
            }elseif($action==='kit'){
                $p['name']=$v['name'];$p['components']=[];
                foreach($v['components'] as $line){
                    if(empty($line['link_id'])&&empty($line['quantity']))continue;
                    $w=self::link($c,(int)($line['link_id']??0));self::med($c,$w->medication_id);
                    abort_if(isset($p['components'][$w->id]),422,'Componente repetido.');
                    $p['components'][$w->id]=self::milli($line['quantity']??null);
                }abort_unless($p['components'],422,'Informe componentes.');$opId=self::make($u,$c,'kit',$p);
            }elseif($action==='kit_issue'){
                abort_unless($n%1000===0&&$n<=100000,422,'Informe de 1 a 100 kits inteiros.');
                $op=self::op($c,(int)$v['operation_id'],'kit');abort_unless($op->status==='approved'&&(int)$op->version===(int)$v['version'],409);
                $p+=['kit_id'=>$op->id,'milli'=>$n];$opId=self::make($u,$c,'kit_issue',$p,'completed');
                foreach(self::data($op)['components'] as $linkId=>$amount){
                    $w=self::link($c,(int)$linkId);$m=self::med($c,$w->medication_id);$cfg=json_decode($m->configuration??'{}',true);abort_if(!empty($cfg['requires_prescription'])||!empty($cfg['patient_required'])||!empty($cfg['controlled']),422,'Kit operacional não substitui prescrição.');self::balanced($c,$w);
                    $remaining=$amount*intdiv($n,1000);
                    foreach(DB::table('pharmacy_lots')->where('link_id',$w->id)->where('unit_id',$c->unit_id)->where('expires_on','>=',today()->toDateString())->where('milli','>',0)->orderBy('expires_on')->orderBy('id')->get() as $lot){
                        $take=min($remaining,$lot->milli);if($take>0)self::movement($u,$c,$w,$lot,-$take,'Kit entregue #'.$opId.' - '.$p['reason']);$remaining-=$take;if($remaining===0)break;
                    }abort_unless($remaining===0,422,'Componentes insuficientes. Nenhum componente foi baixado.');
                }
            }else{
                $kind=match($action){'receipt_approve'=>'receipt','replenish_approve'=>'replenish','purchase_approve'=>'purchase','transfer_approve','transfer_receive'=>'transfer','dispense_approve'=>'dispense','inventory_submit','inventory_approve'=>'inventory','adjust_approve'=>'adjust','kit_approve'=>'kit','reject'=>$v['kind'],default=>abort(404)};
                $op=self::op($c,(int)$v['operation_id'],$kind,$action==='transfer_receive');$opId=$op->id;$d=self::data($op);$ver=(int)$v['version'];
                if($action==='reject'){
                    $needed=match($kind){'receipt'=>'entries.validate','replenish'=>'replenishment.manage','purchase'=>'purchases.request','transfer'=>'transfers.approve','dispense'=>'dispensing.execute','inventory'=>'inventory.approve','adjust'=>'adjustments.approve','kit'=>'kits.validate',default=>abort(422)};
                    abort_unless(self::allow($u,$needed),403);self::transition($u,$op,$ver,'pending','rejected',false);
                }elseif($action==='receipt_approve'){
                    self::crf($u);$w=self::link($c,$d['link_id']);self::med($c,$w->medication_id);self::balanced($c,$w);
                    if($d['purchase_id']){
                        $purchase=self::op($c,(int)$d['purchase_id'],'purchase');$pd=self::data($purchase);
                        abort_unless($purchase->status==='authorized'&&(int)$pd['link_id']===(int)$w->id,422,'Compra incompatível.');
                        $received=0;foreach(DB::table('pharmacy_operations')->where('network_id',$c->network_id)->where('unit_id',$c->unit_id)->where('kind','receipt')->where('status','completed')->get() as $old){$x=self::data($old);if((int)($x['purchase_id']??0)===(int)$purchase->id)$received+=$x['milli'];}
                        abort_unless($received+$d['milli']<=$pd['milli'],422,'Recebimento supera pedido autorizado.');
                        if($received+$d['milli']===$pd['milli'])self::transition($u,$purchase,$purchase->version,'authorized','received',false);
                    }
                    self::transition($u,$op,$ver,'pending','completed');$lot=self::ensureLot($c,$w,$d['batch'],$d['expiry']);self::movement($u,$c,$w,$lot,$d['milli'],'Entrada conferida #'.$opId);
                }elseif($action==='transfer_approve'){
                    self::destination($c,(int)$op->destination_unit_id);$lot=self::lot($c,$d['lot_id']);$w=self::link($c,$lot->link_id);
                    self::transition($u,$op,$ver,'pending','in_transit');self::movement($u,$c,$w,$lot,-$d['milli'],'Expedição #'.$opId);
                }elseif($action==='transfer_receive'){
                    self::crf($u);$w=self::link($c,$d['link_id']);$src=DB::table('pharmacy_lots')->where('id',$d['lot_id'])->where('link_id',$w->id)->where('unit_id',$op->unit_id)->first();abort_unless($src,404);
                    self::transition($u,$op,$ver,'in_transit','completed',false);$lot=self::ensureLot($c,$w,$src->batch,$src->expires_on);
                    self::movement($u,$c,$w,$lot,$d['milli'],'Transferência recebida #'.$opId,true);
                }elseif($action==='dispense_approve'){
                    abort_unless(self::allow($u,'dispensing.view'),403);self::transition($u,$op,$ver,'pending','completed');self::dispense($u,$c,$opId,$d);
                }elseif($action==='inventory_submit'){
                    abort_unless((int)$op->actor_id===(int)$u->id,403);self::transition($u,$op,$ver,'counted','pending',false);
                }elseif(in_array($action,['inventory_approve','adjust_approve'],true)){
                    $lot=self::lot($c,$d['lot_id']);$w=self::link($c,$lot->link_id);abort_unless((int)$lot->version===(int)$d['lot_version'],409,'Lote mudou desde a contagem. Registre nova contagem.');
                    self::transition($u,$op,$ver,'pending','completed');$delta=$d['milli']-$lot->milli;if($delta)self::movement($u,$c,$w,$lot,$delta,'Ajuste aprovado #'.$opId.' - '.$d['reason'],true);
                }else{
                    if($action==='kit_approve')self::crf($u);
                    self::transition($u,$op,$ver,'pending',$action==='purchase_approve'?'authorized':'approved');
                }
                $p+=['operation_id'=>$opId,'previous_status'=>$op->status];
            }
            DB::table('pharmacy_operation_events')->insert(['network_id'=>$c->network_id,'unit_id'=>$c->unit_id,'actor_id'=>$u->id,'role_id'=>$c->role_id,'operation_id'=>$opId,'request_key'=>$v['request_key'],'action'=>$action,'payload'=>self::json($p),'created_at'=>now()]);
            return (int)$opId;
        },3);
    }
}