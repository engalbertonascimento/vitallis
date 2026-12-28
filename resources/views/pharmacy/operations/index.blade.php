@extends('layouts.app')
@section('title',\App\Services\PharmacyOperations::PAGES[$section][0].' | Vitallis')
@section('header',\App\Services\PharmacyOperations::PAGES[$section][0])
@section('subtitle','Farmácia')
@section('content')
@include('pharmacy.ui')
@php
    $ops=\App\Services\PharmacyOperations::class;
    $contextKey=\App\Services\PharmacyMedication::contextKey($c);
    $labels=['pending'=>'Aguardando conferência','approved'=>'Aprovado','authorized'=>'Pedido autorizado','received'=>'Recebido integralmente','ordered'=>'Compra solicitada','in_transit'=>'Em trânsito','completed'=>'Concluído','rejected'=>'Rejeitado','counted'=>'Contagem registrada','quarantine'=>'Quarentena'];
    $kinds=['receipt'=>'Entrada','replenish'=>'Reposição','purchase'=>'Compra','transfer'=>'Transferência','dispense'=>'Dispensação','return'=>'Devolução','inventory'=>'Inventário','adjust'=>'Ajuste','kit'=>'Composição de kit','kit_issue'=>'Kit entregue','issue'=>'Saída operacional'];
    $reviewKind='operations';
    $operationsAvailable=$section==='aprovacoes'&&$reviewTab!=='returned'&&collect($reviewPerm)->contains(fn($perm)=>$ops::allow($u,$perm));
    if($section==='aprovacoes'&&$medQueue!==null){
        $reviewKind='medications';
        if($operationsAvailable&&(request()->query('review_kind')==='operations'||(request()->query('review_kind')!=='medications'&&$medQueue->total()===0&&$rows->total()>0)))$reviewKind='operations';
    }
    $creations=array_intersect_key($actions,array_flip(['link','reconcile','receipt','replenish','purchase','transfer','dispense','dispense_direct','return','inventory','adjust','kit','issue']));
@endphp
<style>
.vt-ops{font-size:13px;max-height:calc(100dvh - 145px);overflow:auto;padding:1px 5px 8px}.vt-ops label{display:block;font-size:12px;font-weight:600;color:#334155}.vt-ops input,.vt-ops select,.vt-ops textarea{display:block;width:100%;border:1px solid #cbd5e1;border-radius:7px;padding:7px 9px;margin-top:4px;background:white;font-size:13px}.vt-ops table{width:100%;border-collapse:collapse;text-align:left}.vt-ops th,.vt-ops td{padding:7px 10px;border-bottom:1px solid #e2e8f0;vertical-align:top}.vt-ops th{background:#f8fafc;color:#475569;font-size:11px}.vt-ops summary{cursor:pointer}.vt-ops .op-primary{display:inline-block;background:#047857;color:white;padding:8px 13px;border-radius:8px;font-size:13px;font-weight:600}.vt-ops .op-card{border:1px solid #e2e8f0;border-radius:12px;background:white;padding:12px;min-width:0}.vt-ops .op-scroll{max-height:310px;overflow:auto}.vt-ops .op-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}.vt-ops .op-action{padding:6px 10px;border:1px solid #b9d9cc;color:#065f46;border-radius:7px;background:white}.vt-ops [hidden]{display:none!important}

.vt-ops .op-review-tabs{display:flex;align-items:center;flex-wrap:wrap;gap:4px;padding:8px 16px;background:white;border:1px solid #e2e8f0;border-radius:12px 12px 0 0}.vt-ops .op-review-tab{font-size:14px;font-weight:600;line-height:20px;color:#475569;padding:8px 12px;border-radius:8px;text-decoration:none}.vt-ops .op-review-tab:hover{background:#f1f5f9}.vt-ops .op-review-tab[aria-current=page]{background:#ecfdf5;color:#047857}.vt-ops .op-review-tab:focus-visible{outline:2px solid #059669;outline-offset:2px}.vt-ops .op-review-tabs + form{margin-top:0!important;border-top:0;border-top-left-radius:0;border-top-right-radius:0}

.vt-ops.op-approvals-fit{max-height:none;overflow:visible;padding:0 1px 1px}
.op-approvals-fit .op-review-tabs{padding:6px 10px;gap:3px}
.op-approvals-fit .op-review-tab{font-size:13px;padding:7px 11px}
.op-approvals-fit .op-review-controls>form{margin-top:0;border-top:0;border-top-left-radius:0;border-top-right-radius:0;padding:9px 12px}
.op-approvals-fit .op-review-kind{width:auto;min-width:150px}
.op-approvals-fit .op-review-list{padding:10px 12px}
.op-approvals-fit .op-review-body{max-height:none;overflow:auto;min-height:0;min-width:0}
.op-approvals-fit .op-review-list th,.op-approvals-fit .op-review-list td{padding:6px 10px;vertical-align:middle}
.op-approvals-fit .op-review-list thead{position:sticky;top:0;z-index:1}
.op-approvals-fit .op-review-list .op-action{display:inline-block;white-space:nowrap}
.op-approvals-fit .op-review-footer{border-top:1px solid #e2e8f0;margin-top:8px;padding-top:8px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;color:#64748b;font-size:12px}
.op-approvals-fit .op-page-links{display:flex;align-items:center;gap:6px}
.op-approvals-fit .op-page-links .op-action{padding:5px 9px}
.op-approvals-fit .op-page-links [aria-disabled=true]{opacity:.45}
@media(min-width:768px){
    .vt-ops.op-approvals-fit[data-fit=true]{display:flex;flex-direction:column;gap:10px;overflow:hidden;min-height:0}
    .op-approvals-fit[data-fit=true]>*{margin-top:0!important;margin-bottom:0!important;flex-shrink:0;min-width:0}
    .op-approvals-fit[data-fit=true]>.op-review-list{flex:1 1 0;min-height:0;display:flex;flex-direction:column;overflow:hidden}
    .op-approvals-fit[data-fit=true] .op-review-list>*{flex-shrink:0}
    .op-approvals-fit[data-fit=true] .op-review-list>.op-review-body{flex:1 1 0;min-height:0;overflow:auto;overscroll-behavior:contain}
}
</style>
<div class="vt-pharmacy-ui vt-ops space-y-3 {{ $section==='aprovacoes'?'op-approvals-fit':'' }}">
    <div class="flex items-center justify-between gap-2"><div><h1 class="text-lg font-semibold">{{ $ops::PAGES[$section][0] }}</h1><p class="text-xs text-slate-500">{{ $c->network_name }} · {{ $c->unit_name }}</p></div></div>
    @if($errors->any())<div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-red-800">@foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>@endif
    @if(session('error'))<div role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">{{ session('error') }}</div>@endif
    @if($creations)
        <div class="op-card">
            <div class="flex flex-wrap gap-2" aria-label="Operações disponíveis">
                @foreach($creations as $action=>$meta)<button type="button" class="op-action" data-op-open="{{ $action }}">{{ $ops::LABELS[$action] }}</button>@endforeach
            </div>
            @foreach($creations as $action=>$meta)
                <section data-op-panel="{{ $action }}" @if(old('_action')!==$action) hidden @endif class="mt-3 border-t border-slate-200 pt-3">
                    <h2 class="mb-2 font-semibold">{{ $ops::LABELS[$action] }}</h2>
                    <form method="POST" action="{{ route('pharmacy.operations.store',[$section,$action]) }}" data-pharmacy-catalog-edit data-pending="{{ old('_action')===$action?'1':'0' }}" novalidate data-vit-confirm="{{ $ops::LABELS[$action] }}?" data-primary="Confirmar" data-message="Confira os dados e o contexto da unidade. A operação será registrada em auditoria.">
                        @include('pharmacy.operations.hidden',['action'=>$action])
                        <div class="op-grid">
                            @include('pharmacy.operations.fields',['action'=>$action])
                            <label class="md:col-span-2">Motivo / referência *<textarea name="reason" required rows="2" maxlength="1000" placeholder="Informe motivo, destino ou referência da operação">{{ old('_action')===$action?old('reason'):'' }}</textarea></label>
                        </div>
                        <div class="mt-3 flex justify-end gap-2"><button class="op-action" type="button" data-op-close>Cancelar</button><button class="op-primary" type="submit">{{ $ops::LABELS[$action] }}</button></div>
                    </form>
                </section>
            @endforeach
        </div>
    @endif
    @if($section==='aprovacoes')
        <div class="op-review-controls">
        <nav class="op-review-tabs" aria-label="Situação das aprovações">
            @foreach(\App\Services\PharmacyApprovalQueue::TABS as $key=>$label)
                <a href="{{ route('pharmacy.operations.index',['section'=>'aprovacoes','review_tab'=>$key,'review_kind'=>$reviewKind]) }}"
                   @if($reviewTab===$key) aria-current="page" @endif
                   class="op-review-tab">{{ $label }}</a>
            @endforeach
        </nav>
    @endif
    <form method="GET" class="op-card flex flex-wrap items-end gap-3">
        @if($section==='aprovacoes')<input type="hidden" name="review_tab" value="{{ $reviewTab }}">@endif
        @if($section==='aprovacoes'&&$medQueue!==null&&$operationsAvailable)
            <label>Exibir<select class="op-review-kind" name="review_kind" onchange="this.form.requestSubmit()">
                <option value="medications" @selected($reviewKind==='medications')>Medicamentos ({{ $medQueue->total() }})</option>
                <option value="operations" @selected($reviewKind==='operations')>Operações ({{ $rows->total() }})</option>
            </select></label>
        @elseif($section==='aprovacoes')
            <input type="hidden" name="review_kind" value="{{ $reviewKind }}">
        @endif
        <label class="flex-1 min-w-40">Pesquisar<input name="q" value="{{ $search }}" placeholder="Medicamento, lote, paciente ou número"></label>
        @if($section!=='aprovacoes')<label>Situação<select name="status"><option value="">Todas</option>@foreach($labels as $value=>$text)<option value="{{ $value }}" @selected($status===$value)>{{ $text }}</option>@endforeach</select></label>@endif
        <button class="op-primary">Filtrar</button><a href="{{ route('pharmacy.operations.index',$section==='aprovacoes'?['section'=>$section,'review_tab'=>$reviewTab,'review_kind'=>$reviewKind]:$section) }}" class="op-action">Limpar</a>
    </form>
    @if($section==='aprovacoes')</div>@endif
    @if(in_array($section,['estoque','relatorios'],true) && $ops::allow($u,'stock.view'))
        <section class="op-card"><h2 class="font-semibold mb-2">Saldo oficial por medicamento</h2><div class="op-scroll"><table><thead><tr><th>Medicamento</th><th>Unidade</th><th>Saldo</th><th>Identificado por lote</th><th>Disponível válido</th></tr></thead><tbody>
        @forelse($stockRows as $w)
            @php $sum=$lots->where('link_id',$w->id)->sum('milli')/1000;$valid=$lots->where('link_id',$w->id)->filter(fn($l)=>$l->expires_on>=today()->toDateString())->sum('milli')/1000;$balance=(float)($w->quantity??0); @endphp
            <tr><td>{{ $w->name }} · {{ $w->code }}</td><td>{{ $w->unit_label }}</td><td>{{ $balance }}</td><td>{{ $sum }} @if(abs($balance-$sum)>0.0001)<span class="text-amber-700">Conciliação pendente</span>@endif</td><td>{{ abs($balance-$sum)>0.0001?'Bloqueado':$valid }}</td></tr>
        @empty<tr><td colspan="5">Nenhum medicamento vinculado ao estoque.</td></tr>@endforelse</tbody></table></div>{{ $stockRows->links() }}</section>
        @endif
    @if(in_array($section,['estoque','relatorios'],true) && $ops::allow($u,'lots.view'))<section class="op-card"><h2 class="font-semibold mb-2">Lotes e validades</h2><div class="op-scroll"><table><thead><tr><th>Medicamento</th><th>Lote</th><th>Validade</th><th>Saldo</th><th>Situação</th></tr></thead><tbody>
        @forelse($lotRows as $l)<tr><td>{{ $l->name }}</td><td>{{ $l->batch }}</td><td>{{ \Illuminate\Support\Carbon::parse($l->expires_on)->format('d/m/Y') }}</td><td>{{ $ops::decimal($l->milli) }} {{ $l->unit_label }}</td><td>@if($l->expires_on<today()->toDateString())<span class="text-red-700">Vencido</span>@elseif($l->expires_on<=today()->addDays(30)->toDateString())<span class="text-amber-700">Vence em até 30 dias</span>@else Válido @endif</td></tr>@empty<tr><td colspan="5">Nenhum lote.</td></tr>@endforelse</tbody></table></div>{{ $lotRows->links() }}</section>
    @endif
    @if(in_array($section,['reposicao','relatorios'],true))
        <section class="op-card"><h2 class="font-semibold mb-2">Reposição sugerida pelos parâmetros aprovados</h2><div class="op-scroll"><table><thead><tr><th>Medicamento</th><th>Saldo válido</th><th>Quantidade sugerida</th></tr></thead><tbody>@forelse($suggestions as $s)<tr><td>{{ $s['link']->name }}</td><td>{{ $s['available'] }}</td><td>{{ $s['suggested'] }} {{ $s['link']->unit_label }}</td></tr>@empty<tr><td colspan="3">Nenhuma sugestão com parâmetro aprovado e saldo conciliado.</td></tr>@endforelse</tbody></table></div></section>
    @endif
    @if($section==='dispensacao')
        <section class="op-card">
            <h2 class="font-semibold">Prescrições autorizadas na unidade</h2>
            @if($legacy)<p class="rounded bg-amber-50 p-2 mt-2 text-amber-800">{{ $legacy }} item(ns) sem vínculo estruturado; não permitem baixa automática. Não calcule quantidade a partir da dose.</p>@endif
            <div class="op-scroll mt-2"><table><thead><tr><th>Prescrição / paciente</th><th>Medicamento</th><th>Orientação registrada</th><th>Autorizado</th></tr></thead><tbody>
            @forelse($rx as $x)<tr><td>#{{ $x->prescription_id }} · {{ $x->patient }}<div class="text-xs text-slate-500">Item #{{ $x->id }}</div></td><td>{{ $x->medication_name }} {{ $x->presentation }}</td><td>{{ $x->dose }} · {{ $x->route }} · {{ $x->frequency }} · {{ $x->duration }}<div>{{ $x->instructions }}</div></td><td>{{ $x->authorized_quantity }} {{ $x->authorized_unit }}<div>Restante: {{ $ops::decimal($x->remaining) }}</div></td></tr>@empty<tr><td colspan="4">Nenhuma prescrição com quantidade autorizada.</td></tr>@endforelse
            </tbody></table></div><p class="text-xs text-slate-500 mt-2">Até 100 itens por pesquisa. Conferência clínica e de alergias pelo profissional é obrigatória; nenhuma exceção automática foi implementada.</p>
        </section>
    @endif
    @if($section==='aprovacoes'&&$medQueue!==null&&$reviewKind==='medications')
        @include('pharmacy.operations.medication-approvals')
    @endif
    @if($section!=='aprovacoes'||($reviewTab!=='returned'&&$reviewKind==='operations'))
    <section class="op-card {{ $section==='aprovacoes'?'op-review-list':'' }}">
        <h2 class="font-semibold mb-2">{{ $section==='aprovacoes'?($reviewTab==='pending'?'Pendências operacionais':'Registros operacionais decididos'):'Registros e histórico' }} @if($section==='aprovacoes')<span class="ml-2 text-xs font-normal text-slate-500">{{ $rows->total() }}</span>@endif</h2>
        @if($section==='aprovacoes')<div class="op-review-body" tabindex="0" aria-label="Lista de operações">@endif
        @forelse($rows as $record)
            @php
                $payload=$ops::data($record);$buttons=[];
                $same=(int)$record->unit_id===(int)$c->unit_id;
                if($record->status==='pending'&&$same){
                    $action=['receipt'=>'receipt_approve','replenish'=>'replenish_approve','purchase'=>'purchase_approve','transfer'=>'transfer_approve','dispense'=>'dispense_approve','inventory'=>'inventory_approve','adjust'=>'adjust_approve','kit'=>'kit_approve'][$record->kind]??null;
                    if($action&&$ops::allow($u,$ops::ACTIONS[$action][1])&&(int)$record->actor_id!==(int)$u->id&&($section===$ops::ACTIONS[$action][0]||$section==='aprovacoes'))$buttons[]=$action;
                    if(isset($reviewPerm[$record->kind])&&$ops::allow($u,$reviewPerm[$record->kind])&&$section==='aprovacoes')$buttons[]='reject';
                }
                if($same&&$record->kind==='inventory'&&$record->status==='counted'&&(int)$record->actor_id===(int)$u->id&&$ops::allow($u,'inventory.submit')&&$section==='inventario')$buttons[]='inventory_submit';
                if(!$same&&$record->kind==='transfer'&&$record->status==='in_transit'&&$ops::allow($u,'entries.validate')&&in_array($section,['transferencias','aprovacoes','recebimentos'],true))$buttons[]='transfer_receive';
                if($same&&$record->kind==='kit'&&$record->status==='approved'&&$ops::allow($u,'kits.assemble')&&$section==='kits')$buttons[]='kit_issue';
                $linked=isset($payload['link_id'])?$links->firstWhere('id',$payload['link_id']):null;
            @endphp
            <details class="rounded-lg border border-slate-200 mb-2">
                <summary class="p-2.5 flex flex-wrap justify-between gap-2"><span>#{{ $record->id }} · {{ $kinds[$record->kind]??$record->kind }} @if($linked)· {{ $linked->name }}@endif · {{ $record->actor }}</span><span class="text-emerald-800">{{ $labels[$record->status]??$record->status }} · {{ \Illuminate\Support\Carbon::parse($record->created_at)->format('d/m/Y H:i') }}</span></summary>
                <div class="p-3 border-t space-y-2"><div>{{ $payload['reason']??'' }}</div>@if(isset($payload['milli']))<div>Quantidade: {{ $ops::decimal($payload['milli']) }} {{ $linked?->unit_label }}</div>@endif @if(isset($payload['batch']))<div>Lote: {{ $payload['batch'] }} · Validade: {{ $payload['expiry'] }}</div>@endif
                    @if(isset($payload['rx_id']))<div>Item de prescrição #{{ $payload['rx_id'] }} · lote #{{ $payload['lot_id'] }}</div>@endif
                    @if(isset($payload['supplier_id']))<div>Fornecedor #{{ $payload['supplier_id'] }}</div>@endif
                    @if(isset($payload['components']))<div>{{ $payload['name'] }}</div>@foreach($payload['components'] as $id=>$qty)<div>{{ $links->firstWhere('id',$id)?->name??'Componente #'.$id }}: {{ $ops::decimal($qty) }}</div>@endforeach @endif
                    @if($record->destination_unit_id)<div>Origem #{{ $record->unit_id }} · Destino #{{ $record->destination_unit_id }}</div>@endif
                    @if($record->reviewer)<div>Conferente: {{ $record->reviewer }}</div>@endif
                    @foreach($buttons as $action)
                        <form method="POST" action="{{ route('pharmacy.operations.store',[$action==='reject'?'aprovacoes':$ops::ACTIONS[$action][0],$action]) }}" data-pharmacy-catalog-edit novalidate data-vit-confirm="{{ $ops::LABELS[$action] }}?" data-primary="Confirmar" data-message="Confira o registro e a situação. Esta ação será auditada.">
                            @include('pharmacy.operations.hidden',['action'=>$action])
                            <input type="hidden" name="operation_id" value="{{ $record->id }}"><input type="hidden" name="version" value="{{ $record->version }}"><input type="hidden" name="kind" value="{{ $record->kind }}">
                            <div class="op-grid">
                                @if($action==='kit_issue')<label>Número de kits *<input name="quantity" required type="number" min="1" max="100" step="1" placeholder="Quantidade inteira"></label>@endif
                                <label>Justificativa *<input name="reason" required maxlength="1000" placeholder="Informe a justificativa ou destino"></label>
                                @if($action==='dispense_approve')<label class="self-center"><input style="width:auto;display:inline" type="checkbox" name="checked" value="1" required> Conferi identificação, prescrição, quantidade e alertas clínicos.</label>@endif
                                <div class="self-end"><button class="op-primary">{{ $ops::LABELS[$action] }}</button></div>
                            </div>
                        </form>
                    @endforeach
                </div>
            </details>
        @empty<p class="text-slate-500">Nenhum registro encontrado.</p>@endforelse
        @if($section==='aprovacoes')
            </div>
            @include('pharmacy.operations.approval-pager',['page'=>$rows->appends(['review_kind'=>'operations'])])
        @else
            {{ $rows->links() }}
        @endif
    </section>
    @endif
    @if($section==='aprovacoes'&&$reviewTab==='returned'&&$medQueue===null)
        <div class="op-card text-slate-500">Nenhuma fila de correções disponível neste contexto.</div>
    @endif
    @if($events)
    <section class="op-card"><h2 class="font-semibold mb-2">Auditoria de operações</h2><div class="op-scroll"><table><thead><tr><th>Data</th><th>Ação</th><th>Usuário</th><th>Registro</th></tr></thead><tbody>@forelse($events as $e)<tr><td>{{ \Illuminate\Support\Carbon::parse($e->created_at)->format('d/m/Y H:i') }}</td><td>{{ $ops::LABELS[$e->action]??$e->action }}</td><td>{{ $e->actor }}</td><td>{{ $e->operation_id?'#'.$e->operation_id:'Vínculo / conciliação' }}</td></tr>@empty<tr><td colspan="4">Nenhuma operação auditada.</td></tr>@endforelse</tbody></table></div>{{ $events->links() }}</section>
    @endif
</div>
@include('pharmacy.interaction')
<script>
(()=>{
    const root=document.querySelector('.vt-ops');if(!root)return;
    if(root.classList.contains('op-approvals-fit')){
        function fitApprovals(){
            root.removeAttribute('data-fit');
            root.style.height='';
            const list=root.querySelector(':scope > .op-review-list');
            if(!list||window.innerWidth<768)return;
            const bottom=parseFloat(getComputedStyle(root.parentElement).paddingBottom)||0;
            const available=Math.floor(window.innerHeight-root.getBoundingClientRect().top-bottom-2);
            const controls=[...root.children].filter(x=>x!==list).reduce((n,x)=>n+x.getBoundingClientRect().height+10,0);
            const fixed=[...list.children].filter(x=>!x.classList.contains('op-review-body')).reduce((n,x)=>n+x.getBoundingClientRect().height+12,0);
            if(available<controls+fixed+130)return;
            root.style.height=available+'px';
            root.setAttribute('data-fit','true');
        }
        fitApprovals();
        window.addEventListener('resize',fitApprovals);
        document.fonts?.ready.then(fitApprovals);
    }
    const panels=[...root.querySelectorAll('[data-op-panel]')];
    root.querySelectorAll('[data-op-open]').forEach(b=>b.addEventListener('click',()=>{
        const p=panels.find(x=>x.dataset.opPanel===b.dataset.opOpen);
        if(p&&!p.hidden)return;
        // Não fecha os outros formulários preenchidos: alternar não descarta dados.
        if(p){p.hidden=false;p.querySelector('input:not([type=hidden]),select,textarea')?.focus();}
    }));
    root.querySelectorAll('[data-op-close]').forEach(b=>b.addEventListener('click',async()=>{
        const panel=b.closest('[data-op-panel]');
        if(await window.VitallisPharmacyUI.ask('Cancelar preenchimento?','Os dados ainda não salvos deste formulário serão removidos.','Descartar',true)){
            panel.querySelector('form').reset();panel.hidden=true;
        }
    }));
})();
</script>
@endsection