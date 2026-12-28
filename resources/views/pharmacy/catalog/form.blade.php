@extends('layouts.app')
@section('title', ($row?'Editar':'Novo').' cadastro | Vitallis')
@section('header', 'Cadastros auxiliares')
@section('subtitle', 'Farmácia · Cadastros compartilhados')
@section('content')
@include('pharmacy.ui')
<div class="vt-pharmacy-ui vac">
    <div class="vac-grid">
    @include('pharmacy.catalog._config-tabs')
    <div class="vac-panel space-y-3">
    <h1 class="text-xl font-semibold text-slate-900">{{ $row?'Editar cadastro':'Novo cadastro' }}</h1>
    <p class="text-sm text-slate-500">{{ $ctx->network_name }} · {{ \App\Services\PharmacyCatalog::KINDS[$kind] }}</p>
    <form method="POST" action="{{ $row?route('pharmacy.catalog.update',[$kind,$row->id]):route('pharmacy.catalog.store',$kind) }}" data-pharmacy-catalog-edit data-pending="{{ $errors->any()?'1':'0' }}" novalidate data-vit-confirm="{{ $row?'Salvar alterações do cadastro?':'Registrar novo cadastro?' }}" data-primary="Salvar cadastro" data-message="Confira os dados. O registro e as alterações serão mantidos no histórico." class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf @if($row) @method('PUT')<input type="hidden" name="version" value="{{ old('version',$row->version) }}">@endif
        @if($errors->any())<div role="alert" class="m-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-2">
            <label class="text-sm font-medium text-slate-700">Nome *
                <input required maxlength="180" name="name" value="{{ old('name',$row->name??'') }}" placeholder="{{ ['principios-ativos'=>'Nome do princípio ativo','fabricantes'=>'Nome do fabricante','fornecedores'=>'Razão social ou nome','categorias'=>'Nome da categoria','classes-terapeuticas'=>'Nome da classe terapêutica','unidades-de-medida'=>'Nome da unidade de medida','formas-farmaceuticas'=>'Nome da forma farmacêutica','vias-de-administracao'=>'Nome da via de administração','frequencias'=>'Nome da frequência'][$kind] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="text-sm font-medium text-slate-700">Código / sigla {{ $kind==='unidades-de-medida'?'*':'(opcional)' }}
                <input @required($kind==='unidades-de-medida') maxlength="40" name="code" value="{{ old('code',$row->code??'') }}" placeholder="Informe o código ou sigla" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            @if(in_array($kind,['fabricantes','fornecedores'],true))
                <label class="text-sm font-medium text-slate-700">Identificação fiscal (opcional)<input maxlength="50" name="identifier" value="{{ old('identifier',$row->identifier??'') }}" placeholder="Ex.: CNPJ ou identificação estrangeira" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></label>
            @endif
            @if($kind==='fornecedores')
                <label class="text-sm font-medium text-slate-700">E-mail (opcional)<input type="email" maxlength="180" name="email" value="{{ old('email',$row->email??'') }}" placeholder="Ex.: contato@empresa.com.br" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></label>
                <label class="text-sm font-medium text-slate-700">Telefone (opcional)<input type="tel" maxlength="40" name="phone" value="{{ old('phone',$row->phone??'') }}" placeholder="Ex.: (71) 3000-0000" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></label>
            @endif
            <label class="text-sm font-medium text-slate-700 md:col-span-2">Descrição (opcional)<textarea rows="3" maxlength="2000" name="description" placeholder="Informe detalhes úteis para identificar este cadastro" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">{{ old('description',$row->description??'') }}</textarea></label>
            @if($kind==='fabricantes' && (!$row || $row->status==='pending'))<p class="text-xs text-slate-500 md:col-span-2">O cadastro ficará pendente até a validação por uma função autorizada.</p>@endif
        </div>
        <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 bg-slate-50 p-3">
            <span class="mr-auto self-center text-xs text-slate-500">* Campo obrigatório</span>
            <a href="{{ route('pharmacy.catalog.index',$kind) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm text-slate-700">Cancelar</a>
            <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Salvar cadastro</button>
        </footer>
    </form>
</div>
    </div>
</div>
@include('pharmacy.interaction')
@endsection
