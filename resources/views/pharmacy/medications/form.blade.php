@extends('layouts.app')
@section('title','Medicamento | Vitallis')
@section('header','Medicamentos')
@section('subtitle','Farmácia')
@section('content')
@include('pharmacy.ui')
@php
    $med=\App\Services\PharmacyMedication::class;
    $user=auth()->user();
    $fromApprovals=$row&&request()->query('from')==='approvals'&&\App\Services\PharmacyApprovalQueue::available($user);
    $state=$row??(object)['status'=>'draft'];
    $visible=[];$editMap=[];$tabErrors=[];
    foreach($med::TABS as $key=>$label){
        if(($key==='historico'&&!$row)||!$med::canViewTab($user,$key))continue;
        $can=$med::canEdit($user,$state,$key);
        if($key==='estoque'&&!$can&&!$med::allowed($user,'stock.view'))continue;
        if(!$row&&!$can)continue;
        $visible[$key]=$label;$editMap[$key]=$can;
        $tabErrors[$key]=collect($errors->getMessages())->filter(fn($msgs,$field)=>str_starts_with($field,'sections.'.$key.'.'))->flatten()->all();
    }
    $canSave=in_array(true,$editMap,true);
    $manage=$med::allowed($user,'medications.manage')&&$med::canViewTab($user,'identificacao');
    $revisionStatus=$row->revision_status??null;
    $canValidate=(in_array($state->status,['draft','submitted'],true)||($state->status==='active'&&$revisionStatus!==null))&&$med::canValidate($user);
    $canSubmit=($state->status==='draft'||($state->status==='active'&&in_array($revisionStatus,['draft','returned'],true)&&$manage))&&$med::canCreate($user);
    $firstError=collect($tabErrors)->filter(fn($e)=>count($e)>0)->keys()->first();
    $startTab=$firstError??old('active_tab',$tab);
    if(!is_string($startTab)||!isset($visible[$startTab]))$startTab=array_key_first($visible);
    $stockManager=$med::allowed($user,'stock.parameters.manage')&&$med::canEdit($user,$state,'estoque');
    $stockRecord=$data['estoque']??[];
    $approved=$med::decode($stockRecord['approved']??null);
    $proposal=$med::decode($stockRecord['proposal']??null);
    $hasForm=$canSave||$canSubmit||$canValidate;
    $review=$row&&($row->status==='submitted'||($row->status==='active'&&$revisionStatus!==null))&&$canValidate?\App\Services\PharmacyMedicationChanges::review($user,(int)$row->id):null;
    $transitions=[];
    if($row&&$manage){
        if($row->status==='submitted')$transitions['draft']='Devolver ao rascunho';
        if($row->status==='active'){
            if($revisionStatus==='submitted')$transitions['draft']='Devolver revisão';
            $transitions['inactive']='Inativar';
        }
        if($row->status==='inactive')$transitions['draft']='Reabrir para revisão';
    }
@endphp
<style>
#vt-medication [data-med-section][hidden],#vt-medication [data-med-pending][hidden]{display:none!important}
#vt-medication [data-med-tab]{white-space:nowrap}
#vt-medication [data-med-tab][aria-selected=true]{box-shadow:0 1px 2px #064e3b22}
#vt-medication .vt-med-actions button:disabled{opacity:.5;cursor:not-allowed}
</style>
<div class="vt-pharmacy-ui w-full min-w-0 space-y-3" id="vt-medication" data-start-tab="{{ $startTab }}" data-is-new="{{ $row?'0':'1' }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-semibold text-slate-900">{{ $row?$row->name:'Novo medicamento' }}</h1><p class="text-xs text-slate-500">{{ $ctx->network_name }} @if($row)· {{ $row->code }} · {{ $med::STATUS[$row->status] }} @if($revisionStatus&&\App\Services\PharmacyApprovalQueue::available($user)) · {{ match($revisionStatus){'submitted'=>'Revisão aguardando validação','returned'=>'Revisão devolvida',default=>'Revisão em rascunho'} }}@endif @endif</p></div>
        <a href="{{ ($fromApprovals?route('pharmacy.operations.index','aprovacoes'):route('pharmacy.medications.index')) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm text-slate-700">{{ $fromApprovals?'Voltar para aprovações':'Voltar à lista' }}</a>
    </div>
    @if($errors->any())
    <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
        <b>Não foi possível concluir a ação. Confira as mensagens abaixo e os campos indicados nas abas.</b>
        @foreach($errors->getMessages() as $errorKey=>$messages)
            @if(!str_starts_with($errorKey,'sections.'))<div>{{ implode(' ', $messages) }}</div>@endif
        @endforeach
    </div>
    @endif
    @if($review!==null)
        @include('pharmacy.medications.review-changes')
    @endif
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <nav role="tablist" aria-label="Dados do medicamento" class="flex flex-wrap gap-1 border-b border-slate-200 px-3 py-2">
            @foreach($visible as $key=>$label)
                <button type="button" id="vt-tab-{{ $key }}" role="tab" data-med-tab="{{ $key }}" aria-controls="vt-panel-{{ $key }}" aria-selected="{{ $startTab===$key?'true':'false' }}" class="rounded-lg px-3 py-2 text-xs font-medium {{ $startTab===$key?'bg-emerald-700 text-white':'text-slate-600 hover:bg-slate-100' }}">{{ $label }}
                    @if(isset($review['sections'][$key]))<span class="ml-1 rounded-full bg-amber-50 px-1.5 py-0.5 text-amber-800" title="Campos alterados">{{ count($review['sections'][$key]) }}</span>@endif
                    @if(count($tabErrors[$key]))<span class="ml-1 rounded-full bg-red-100 px-1.5 py-0.5 text-red-800" aria-label="{{ count($tabErrors[$key]) }} erros">{{ count($tabErrors[$key]) }}</span>@endif
                </button>
            @endforeach
        </nav>
        @if($hasForm)
        <form id="vt-med-joint" method="POST" action="{{ $row?route('pharmacy.medications.update',[$row->id,'conjunto']):route('pharmacy.medications.store') }}" data-med-form novalidate>
            @csrf
            @if($row) @method('PUT') @endif
            <input type="hidden" name="joint" value="1">
            @if($fromApprovals)<input type="hidden" name="from" value="approvals">@endif
            <input type="hidden" name="context_key" value="{{ old('context_key',$med::contextKey($ctx)) }}">
            <input type="hidden" name="version" value="{{ old('version',$row->version??0) }}">
            <input type="hidden" name="stock_version" value="{{ old('stock_version',$stockRecord['version']??0) }}">
            <input type="hidden" name="active_tab" value="{{ $startTab }}">
        @endif
        @foreach($visible as $key=>$label)
            @php
                $tab=$key;$sectionPrefix=$tab;$editable=$editMap[$tab];$record=$data[$tab]??[];
                $isStock=$tab==='estoque';
                if($isStock)$record=$editable?($stockManager?($approved?:$proposal):($proposal?:$approved)):($approved?:$proposal);
                $val=fn($field,$default=null)=>$editable?old('sections.'.$tab.'.'.$field,$record[$field]??$default):($record[$field]??$default);
            @endphp
            <section id="vt-panel-{{ $key }}" role="tabpanel" aria-labelledby="vt-tab-{{ $key }}" data-med-section="{{ $key }}" @if($startTab!==$key) hidden @endif>
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 pt-3">
                    <h2 class="text-sm font-semibold text-slate-800">{{ $label }}</h2>
                    @if(!$editable&&$tab!=='historico')<span class="rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-600">Somente leitura</span>@endif
                    @if($editable)
                        <input type="hidden" name="changed[{{ $tab }}]" value="1" data-med-changed @disabled(!old('changed.'.$tab))>
                        <span data-med-pending @if(!old('changed.'.$tab)) hidden @endif class="text-xs text-amber-700">Alterações pendentes</span>
                    @endif
                </div>
                @if(count($tabErrors[$key]))
                    <ul role="alert" class="mx-4 mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800">@foreach($tabErrors[$key] as $message)<li>{{ $message }}</li>@endforeach</ul>
                @endif
                @if($tab==='historico')
                    @include('pharmacy.medications.history')
                @else
                    @if($isStock)
                        <div class="mx-4 mt-3 rounded-lg bg-slate-50 p-3 text-sm">
                            <b>Unidade:</b> {{ $ctx->unit_name }}
                            <div>Parâmetros aprovados: {{ $approved?'Mínimo '.$approved['minimum'].' · Máximo '.$approved['maximum'].' · Reposição '.$approved['reorder']:'Não definidos' }}</div>
                            @if($proposal)<div class="text-amber-700">Proposta pendente: mínimo {{ $proposal['minimum'] }} · máximo {{ $proposal['maximum'] }} · reposição {{ $proposal['reorder'] }} · prazo {{ $proposal['lead_days'] }} dia(s) · {{ $proposal['notes']??'' }}</div>@endif
                            @if($editable)<p class="mt-1 text-xs text-slate-500">{{ $stockManager?'Os valores informados serão parâmetros aprovados da unidade.':'Os valores informados serão enviados como proposta de parâmetros da unidade.' }}</p>@endif
                        </div>
                    @endif
                    @include('pharmacy.medications.fields')
                @endif
            </section>
        @endforeach
        @if($hasForm)</form>@endif
        @if($hasForm||$transitions||($row&&$stockManager&&$proposal))
        <footer class="vt-med-actions flex flex-wrap items-end justify-end gap-2 border-t border-slate-200 bg-slate-50 p-3">
            <a href="{{ $row?route('pharmacy.medications.show',$row->id):route('pharmacy.medications.index') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm">Cancelar</a>
            @if($canSave)
                <span data-med-save-note class="mr-auto self-center text-xs text-slate-500" hidden>Nenhuma alteração pendente.</span>
                <button disabled data-med-submit form="vt-med-joint" type="submit" name="intent" value="save" class="rounded-lg border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-800">{{ $state->status==='draft'?'Salvar rascunho':'Salvar alterações' }}</button>
            @endif
            @if($canSubmit)
                <button disabled data-med-submit form="vt-med-joint" type="submit" name="intent" value="submit" class="rounded-lg px-4 py-2 text-sm font-semibold {{ $canValidate?'border border-emerald-200 bg-white text-emerald-800':'bg-emerald-700 text-white' }}">Enviar para validação</button>
            @endif
            @if($canValidate)
                <button disabled data-med-submit form="vt-med-joint" type="submit" name="intent" value="validate" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Salvar e validar</button>
            @endif
            @if($row&&$stockManager&&$proposal)
                <form method="POST" action="{{ route('pharmacy.medications.stock',$row->id) }}" data-med-transition novalidate data-vit-confirm="Aprovar proposta?" data-primary="Aprovar" data-person="{{ $row->name }}" data-message="Os parâmetros propostos passarão a ser os aprovados desta unidade.">
                    @csrf @method('PUT')<input type="hidden" name="operation" value="accept"><input type="hidden" name="version" value="{{ $stockRecord['version'] }}"><button class="rounded-lg border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-800">Aprovar proposta pendente</button>
                </form>
            @endif
            @foreach($transitions as $target=>$label)
                <form method="POST" action="{{ route('pharmacy.medications.transition',$row->id) }}" data-med-transition novalidate data-vit-confirm="{{ $label }}?" data-person="{{ $row->name }}" data-primary="{{ $label }}" data-danger="1" data-message="{{ $target==='inactive'&&$revisionStatus?'A versão vigente ficará indisponível e a revisão em aberto será cancelada. O histórico será preservado.':'A situação e o responsável serão registrados no histórico.' }}" class="flex flex-wrap items-end gap-2">
                    @csrf @method('PATCH') @if($fromApprovals)<input type="hidden" name="from" value="approvals">@endif<input type="hidden" name="version" value="{{ $row->version }}"><input type="hidden" name="target" value="{{ $target }}">
                    <label class="text-xs">Motivo<input required name="reason" value="{{ old('target')===$target?old('reason',''):'' }}" maxlength="1000" placeholder="Informe o motivo" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
                    <button class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold {{ $target==='inactive'?'text-red-700':'text-emerald-800' }}">{{ $label }}</button>
                </form>
            @endforeach
        </footer>
        @endif
        <noscript><p class="p-3 text-sm text-red-700">Ative JavaScript para navegar entre as abas e salvar o cadastro.</p></noscript>
    </div>
</div>
@include('pharmacy.interaction')
@include('pharmacy.medications.scripts')
@endsection
