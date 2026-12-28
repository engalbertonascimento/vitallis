@extends('layouts.app')
@section('title','Configurar permissões | Vitallis')
@section('header','Funções e Permissões')
@section('subtitle','Configuração de permissões por unidade')
@section('content')
@include('roles._style')
@php
    $initialModule=str_starts_with($role->slug,'pharmacy-')?'pharmacy':(in_array($role->slug,['doctor','nursing','demo-v1-medico'],true)?'medical_records':array_key_first($groups));
    $scopeLabel=match($role->scope_type){'global'=>'Todas as redes e unidades','network'=>'Rede '.$unit->network?->name,'unit'=>$unit->name.' · '.$unit->network?->name};
    $url=route($mode==='unit'?'roles.update-unit-permissions':'roles.update-defaults',['role'=>$role->id]+$query);
    $defaultMode=$mode==='defaults';
@endphp
<div class="vrp-shell" data-fit>
    <div class="vrp-head">
        <h1>Central de Funções e Permissões</h1>
        <div class="vrp-actions">
            <a href="{{ $returnUrl }}" class="vrp-btn">Voltar para funções</a>
            @if(auth()->user()->hasPermission('roles.manage'))
                <a class="vrp-btn" href="{{ route('roles.create',$query) }}">+ Nova função</a>
            @endif
        </div>
    </div>
    @include('roles._errors')
    @include('roles._context-selector')
    <div class="vrp-toolbar vrp-mode-toolbar">
        <div class="vrp-actions" aria-label="Tipo de configuração">
            <a href="{{ route('roles.edit',['role'=>$role->id]+$query) }}" class="vrp-btn {{ !$defaultMode?'vrp-btn-primary':'' }}" @if(!$defaultMode) aria-current="page" @endif>Nesta unidade</a>
            <a href="{{ route('roles.home-page',['role'=>$role->id]+$query) }}" class="vrp-btn">Tela inicial</a>
            @if($canDefaults)<a href="{{ route('roles.edit',['role'=>$role->id,'mode'=>'defaults']+$query) }}" class="vrp-btn {{ $defaultMode?'vrp-btn-primary':'' }}" @if($defaultMode) aria-current="page" @endif>Padrão da função</a>@endif
        </div>
        @unless($defaultMode)@include('roles._legend')@endunless
    </div>
    @if($defaultMode)
        <div class="vrp-inline-note"><strong>Padrão da função — {{ $scopeLabel }}:</strong> alterações afetam os contextos deste escopo que utilizam Herdar. As exceções específicas são preservadas.</div>
    @endif
    @unless($canSave)<div class="vrp-inline-note">Somente leitura. Seu acesso não permite alterações.</div>@endunless
    <form class="vrp-flex" data-vrp-form data-vrp-async method="POST" action="{{ $url }}"
        @if($canSave) data-vit-confirm="{{ $defaultMode?'Alterar padrão da função?':'Salvar permissões desta unidade?' }}" data-primary="Salvar permissões"
        data-person="{{ $role->name }}" data-detail="{{ $defaultMode?$scopeLabel:$unit->name.' · '.$unit->network?->name }}"
        data-message="{{ $defaultMode?'A mudança do padrão será aplicada a todos os contextos que herdarem esta função.':'A alteração será aplicada exclusivamente à função e à unidade selecionadas.' }}" @if($defaultMode) data-danger="1" @endif @endif>
        @csrf @method('PUT')
        <input type="hidden" name="unit_id" value="{{ $unit->id }}">
        <input type="hidden" name="network_id" value="{{ $unit->network_id }}">
        <input type="hidden" name="revision" value="{{ $revision }}">
        @include('roles._matrix')
        <footer class="vrp-footer">
            <div>
                <span class="vrp-muted">{{ $role->name }} · {{ $defaultMode?'Padrão da função':$unit->name }}</span>
                <span class="vrp-pending" data-vrp-pending aria-live="polite"></span>
                <div data-vrp-save-feedback role="status" aria-live="polite" style="font-size:13px" hidden></div>
                @unless($defaultMode)<div class="vrp-help">Acesso da função nesta unidade; exceções individuais e requisitos do módulo continuam válidos.</div>@endunless
            </div>
            <div class="vrp-actions">
                <a class="vrp-btn" href="{{ $returnUrl }}">{{ $canSave?'Cancelar':'Voltar' }}</a>
                @if($canSave)<button type="submit" class="vrp-btn vrp-btn-primary" data-vrp-save>Salvar permissões</button>@endif
            </div>
        </footer>
    </form>
</div>
@include('partials.vitallis-confirmacao')
@include('roles._matrix-script')
@include('roles._fit')
@endsection
