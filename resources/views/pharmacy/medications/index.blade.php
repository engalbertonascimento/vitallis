@extends('layouts.app')
@section('title','Medicamentos | Vitallis')
@section('header','Medicamentos')
@section('subtitle','Farmácia')
@section('content')
@include('pharmacy.ui')
@php $med=\App\Services\PharmacyMedication::class; @endphp
<style>
#vt-med-list{display:flex;flex-direction:column;gap:8px;min-height:0}
#vt-med-list .vt-med-list-table{display:flex;flex-direction:column;min-height:0;flex:1}
#vt-med-list .vt-med-list-scroll{min-height:0;overflow:auto;flex:1}
#vt-med-list table{width:100%;table-layout:fixed}
#vt-med-list th,#vt-med-list td{padding:7px 12px;line-height:1.25;overflow-wrap:anywhere}
#vt-med-list thead{position:sticky;top:0;z-index:1;background:#f8fafc}
#vt-med-list .vt-med-line{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#vt-med-list .vt-med-pager{flex-shrink:0}
@media(max-width:767px){#vt-med-list{height:auto!important}#vt-med-list table{min-width:720px}}
</style>
<div id="vt-med-list" class="vt-pharmacy-ui w-full min-w-0">
    @if($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    <div class="flex justify-end">@if($med::canCreate(auth()->user()))<a href="{{ route('pharmacy.medications.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Novo medicamento</a>@endif</div>
    <form method="GET" class="flex flex-wrap items-end gap-2 rounded-xl border border-slate-200 bg-white p-2">
        <label class="min-w-48 flex-1 text-xs font-medium">Pesquisar<input type="search" name="q" placeholder="Nome, nome comercial ou código" value="{{ $filters['q']??'' }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></label>
        <label class="text-xs font-medium">Situação<select name="status" class="mt-1 block rounded-lg border-slate-300 text-sm"><option value="">Todas</option>@foreach($med::STATUS as $key=>$label)<option value="{{ $key }}" @selected(($filters['status']??'')===$key)>{{ $label }}</option>@endforeach</select></label>
        <label class="text-xs font-medium">Por página<select name="per_page" class="mt-1 block rounded-lg border-slate-300 text-sm">@foreach([4,6,8,12,16] as $size)<option value="{{ $size }}" @selected($rows->perPage()===$size)>{{ $size }}</option>@endforeach</select></label>
        <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm text-white">Filtrar</button>
        <a href="{{ route('pharmacy.medications.index') }}" class="px-2 py-2 text-sm text-emerald-700">Limpar</a>
    </form>
    <div class="vt-med-list-table overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="vt-med-list-scroll"><table class="text-left text-sm"><thead class="text-xs uppercase text-slate-500"><tr><th style="width:34%">Medicamento</th><th style="width:15%">Código</th><th style="width:23%">Apresentação</th><th style="width:17%">Situação</th><th style="width:11%" class="text-right">Acesso</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse($rows as $row)
            <tr><td><a class="vt-med-line font-medium text-slate-900 hover:text-emerald-700" title="{{ $row->name }}" href="{{ route('pharmacy.medications.show',$row->id) }}">{{ $row->name }}</a>@if($row->trade_name)<div title="{{ $row->trade_name }}" class="vt-med-line text-xs text-slate-500">{{ $row->trade_name }}</div>@endif</td><td><span class="vt-med-line" title="{{ $row->code }}">{{ $row->code }}</span></td><td><span class="vt-med-line" title="{{ $row->presentation }}">{{ $row->presentation?:'—' }}</span></td><td><span class="inline-block rounded-full px-2 py-1 text-xs {{ $row->status==='active'?'bg-emerald-50 text-emerald-700':($row->status==='submitted'?'bg-amber-50 text-amber-700':'bg-slate-100 text-slate-600') }}">{{ $med::STATUS[$row->status] }}</span>@if($row->revision_status??null)<div class="text-xs text-amber-700">{{ match($row->revision_status){'submitted'=>'Revisão pendente','returned'=>'Revisão devolvida',default=>'Revisão em rascunho'} }}</div>@endif</td><td class="text-right"><a class="inline-block rounded-lg border border-slate-200 px-2 py-1.5 text-xs text-emerald-700" href="{{ route('pharmacy.medications.show',$row->id) }}">Visualizar</a></td></tr>
        @empty<tr><td colspan="5" class="py-8 text-center text-slate-500">Nenhum medicamento encontrado.</td></tr>@endforelse
        </tbody></table></div>
        <div class="vt-med-pager flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-3 py-2 text-xs text-slate-600">
            <span>{{ $rows->firstItem()??0 }}–{{ $rows->lastItem()??0 }} de {{ $rows->total() }}</span>
            <div class="flex items-center gap-2">
                @if($rows->previousPageUrl())<a class="rounded-lg border border-slate-200 px-3 py-2" href="{{ $rows->previousPageUrl() }}">Anterior</a>@endif
                <span>{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
                @if($rows->nextPageUrl())<a class="rounded-lg border border-slate-200 px-3 py-2 text-emerald-700" href="{{ $rows->nextPageUrl() }}">Próxima</a>@endif
            </div>
        </div>
    </div>
</div>
<script>
(function(){
    const root=document.getElementById('vt-med-list');if(!root)return;
    function fit(){
        if(window.innerWidth<768){root.style.height='';return;}
        const parent=root.parentElement;
        const bottom=Number.parseFloat(getComputedStyle(parent).paddingBottom)||0;
        const available=window.innerHeight-root.getBoundingClientRect().top-bottom-2;
        root.style.height=Math.max(220,available)+'px';
    }
    fit();window.addEventListener('resize',fit);
    // Escolha inicial conforme a área real; escolha manual na URL prevalece.
    const url=new URL(location.href);
    if(!url.searchParams.has('per_page')&&!url.searchParams.has('page')&&window.innerWidth>=768){
        const body=root.querySelector('.vt-med-list-scroll');
        const header=body.querySelector('thead').getBoundingClientRect().height||33;
        const height=body.querySelector('tbody tr')?.getBoundingClientRect().height||44;
        const capacity=Math.floor((body.clientHeight-header)/Math.max(44,height));
        const ideal=[4,6,8,12,16].filter(n=>n<=capacity).pop()||4;
        const select=root.querySelector('[name=per_page]');
        if(Number(select.value)!==ideal){url.searchParams.set('per_page',ideal);location.replace(url.href);}
    }
})();
</script>
@endsection
