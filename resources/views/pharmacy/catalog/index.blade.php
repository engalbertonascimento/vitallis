@extends('layouts.app')
@section('title', \App\Services\PharmacyCatalog::KINDS[$kind].' | Vitallis')
@section('header', 'Cadastros auxiliares')
@section('subtitle', 'Farmácia · Cadastros compartilhados')
@section('content')
@include('pharmacy.ui')
@php
    $catalog=\App\Services\PharmacyCatalog::class;
    $canCreate=$catalog::canEdit(auth()->user(),$kind);
    $canStatus=\App\Services\PharmacyAccess::allows(auth()->user(),$catalog::statusPermission($kind));
    $showActions=$canStatus||$rows->contains(fn($r)=>$catalog::canEdit(auth()->user(),$kind,$r));
@endphp
<div class="vt-pharmacy-ui vac">
    <div class="vac-grid">
    @include('pharmacy.catalog._config-tabs')
    <div class="vac-list">
    <div class="vac-head flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-semibold text-slate-900">{{ $catalog::KINDS[$kind] }}</h1>
        <p class="text-xs text-slate-500">{{ $ctx->network_name }} · Cadastros compartilhados na rede</p></div>
        @if($canCreate)<a href="{{ route('pharmacy.catalog.create',$kind) }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Novo cadastro</a>@endif
    </div>

    @if($errors->any())<div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    <form method="GET" action="{{ route('pharmacy.catalog.index',$kind) }}" class="vac-filter">
        <label class="min-w-48 flex-1 text-sm font-medium text-slate-700">Pesquisar
            <input type="search" name="q" value="{{ $filters['q']??'' }}" placeholder="{{ match($kind) {
                'principios-ativos'=>'Nome do princípio ativo ou código',
                'fabricantes'=>'Nome, código ou identificação do fabricante',
                'fornecedores'=>'Razão social, código ou identificação',
                'categorias'=>'Nome da categoria ou código',
                'classes-terapeuticas'=>'Nome da classe terapêutica ou código',
                'unidades-de-medida'=>'Nome ou sigla da unidade',
                'formas-farmaceuticas'=>'Nome da forma farmacêutica ou código',
                'vias-de-administracao'=>'Nome da via ou código',
                'frequencias'=>'Nome da frequência ou código',
                default=>'Nome ou código'
            } }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-sm font-medium text-slate-700">Situação
            <select name="status" class="mt-1 block rounded-lg border-slate-300 text-sm"><option value="">Todas</option>
                @foreach($catalog::STATUS as $value=>$label) @if($value!=='pending'||$kind==='fabricantes')<option value="{{ $value }}" @selected(($filters['status']??'')===$value)>{{ $label }}</option>@endif @endforeach
            </select>
        </label>
        <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
        <a href="{{ route('pharmacy.catalog.index',$kind) }}" class="px-2 py-2 text-sm text-emerald-700">Limpar</a>
    </form>
    <div class="vac-scroll" role="region" tabindex="0" aria-label="Lista de cadastros"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Nome</th><th class="px-4 py-3">Código / sigla</th><th class="px-4 py-3">Situação</th><th class="px-4 py-3">Consulta</th>@if($showActions)<th class="px-4 py-3 text-right">Ações</th>@endif</tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($rows as $row)
                <tr><td class="px-4 py-3 font-medium text-slate-900"><a class="hover:text-emerald-700" href="{{ route('pharmacy.catalog.history',[$kind,$row->id]) }}">{{ $row->name }}</a>
                    @if($row->identifier)<div class="text-xs font-normal text-slate-500">{{ $row->identifier }}</div>@endif</td>
                <td class="px-4 py-3 text-slate-600">{{ $row->code?:'—' }}</td>
                <td class="px-4 py-3"><span class="rounded-full px-2 py-1 text-xs font-medium {{ $row->status==='active'?'bg-emerald-50 text-emerald-700':($row->status==='pending'?'bg-amber-50 text-amber-700':'bg-slate-100 text-slate-600') }}">{{ $catalog::STATUS[$row->status] }}</span></td>
                <td class="px-4 py-3"><a class="text-emerald-700 hover:underline" href="{{ route('pharmacy.catalog.history',[$kind,$row->id]) }}">Visualizar</a></td>
                @if($showActions)<td class="px-4 py-2"><div class="flex items-center justify-end gap-2">
                    @if($catalog::canEdit(auth()->user(),$kind,$row))<a class="rounded-lg border border-slate-200 px-3 py-1.5 text-slate-700 hover:bg-slate-50" href="{{ route('pharmacy.catalog.edit',[$kind,$row->id]) }}">Editar</a>@endif
                    @if($canStatus)
                        <?php $action=$row->status==='active'?'Inativar':($row->status==='pending'?'Validar':'Reativar'); ?>
                        <form method="POST" action="{{ route('pharmacy.catalog.status',[$kind,$row->id]) }}" data-vit-confirm="{{ $action }} cadastro?" data-person="{{ $row->name }}" data-detail="{{ $catalog::KINDS[$kind] }}" data-primary="{{ $action }}" data-danger="{{ $row->status==='active'?'1':'0' }}" data-message="Confirme a mudança de situação. O histórico será preservado.">
                            @csrf @method('PATCH')
                            <input type="hidden" name="version" value="{{ $row->version }}"><input type="hidden" name="status" value="{{ $row->status==='active'?'inactive':'active' }}">
                            <button class="rounded-lg border border-slate-200 px-3 py-1.5 {{ $row->status==='active'?'text-red-700':'text-emerald-700' }}">{{ $action }}</button>
                        </form>
                    @endif
                </div></td>@endif</tr>
            @empty<tr><td colspan="{{ $showActions?5:4 }}" class="px-4 py-8 text-center text-slate-500">Nenhum cadastro encontrado.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="vac-pages">{{ $rows->links() }}</div>
</div>
    </div>
</div>
@include('pharmacy.interaction')
@endsection
