@extends('layouts.app')
@section('title','Nova função | Vitallis')
@section('header','Funções e Permissões')
@section('subtitle','Cadastro de função')
@section('content')
@include('roles._style')
@php
    $mode='create';$canSave=true;
    $scope=old('scope_type','unit');
    $networkValue=(string)old('network_id',$networkId);
    $unitValue=(string)old('unit_id',$unitId);
@endphp
<div class="vrp-shell" data-fit>
    <div class="vrp-head"><div><a href="{{ $returnUrl }}" class="vrp-link">← Voltar</a><h1 style="margin-top:4px">Nova função</h1></div></div>
    @include('roles._errors')
    <form data-vrp-form class="vrp-flex" method="POST" action="{{ route('roles.store') }}" data-vit-confirm="Criar função?" data-primary="Criar função" data-message="Confira o nome, o escopo e as permissões selecionadas.">
        @csrf
        <nav class="vrp-tabs" role="tablist" aria-label="Etapas de criação">
            <button type="button" role="tab" aria-selected="true" data-create-tab="details">Dados e escopo</button>
            <button type="button" role="tab" aria-selected="false" data-create-tab="permissions">Permissões padrão</button>
        </nav>
        <section data-create-page="details" class="vrp-panel vrp-body vrp-scroll">
            <div class="vrp-details-grid">
                <label class="vrp-field"><span>Nome da função *</span><input name="name" required maxlength="255" value="{{ old('name') }}" data-vrp-detail-control data-initial="" placeholder="Ex.: Contas médicas"></label>
                <label class="vrp-field"><span>Identificador</span><input name="slug" maxlength="255" value="{{ old('slug') }}" data-vrp-detail-control data-initial="" placeholder="Gerado automaticamente se estiver vazio"></label>
                <label class="vrp-field vrp-span"><span>Descrição</span><textarea name="description" maxlength="255" data-vrp-detail-control data-initial="">{{ old('description') }}</textarea></label>
                <label class="vrp-field vrp-span"><span>Escopo *</span>
                    <select name="scope_type" id="vrp-scope" required data-vrp-detail-control data-initial="unit">
                        @if($canGlobal)<option value="global" @selected($scope==='global')>Global · todas as redes e unidades</option>@endif
                        @if($networkChoices)<option value="network" @selected($scope==='network')>Rede · rede selecionada</option>@endif
                        <option value="unit" @selected($scope==='unit')>Unidade · unidade selecionada</option>
                    </select>
                </label>
                <label class="vrp-field" id="vrp-network-field"><span>Rede *</span>
                    <select name="network_id" id="vrp-create-network" data-vrp-detail-control data-initial="{{ $networkId?:'' }}">
                        <option value="">Selecione uma rede</option>
                        @foreach($networks as $network)<option value="{{ $network->id }}" data-network-scope="{{ in_array((int)$network->id,$networkChoices,true)?'1':'0' }}" @selected($networkValue===(string)$network->id)>{{ $network->name }}</option>@endforeach
                    </select>
                </label>
                <label class="vrp-field" id="vrp-unit-field"><span>Unidade *</span>
                    <select name="unit_id" id="vrp-create-unit" data-vrp-detail-control data-initial="{{ $unitId }}">
                        <option value="">Selecione uma unidade</option>
                        @foreach($units as $unit)<option value="{{ $unit->id }}" data-network="{{ $unit->network_id }}" @selected($unitValue===(string)$unit->id)>{{ $unit->name }}</option>@endforeach
                    </select>
                </label>
                <div class="vrp-span"><button class="vrp-btn" type="button" data-next-permissions>Selecionar permissões →</button></div>
            </div>
        </section>
        <section class="vrp-flex" data-create-page="permissions" hidden>@include('roles._matrix')</section>
        <footer class="vrp-footer">
            <span class="vrp-pending" data-vrp-pending aria-live="polite"></span>
            <div class="vrp-actions"><a class="vrp-btn" href="{{ $returnUrl }}">Cancelar</a><button class="vrp-btn vrp-btn-primary" type="submit">Criar função</button></div>
        </footer>
    </form>
</div>
@include('partials.vitallis-confirmacao')
<script>
(()=> {
 const root=document.querySelector('.vrp-shell'),form=root.querySelector('form'),scope=document.getElementById('vrp-scope'),network=document.getElementById('vrp-create-network'),unit=document.getElementById('vrp-create-unit');
 const nf=document.getElementById('vrp-network-field'),uf=document.getElementById('vrp-unit-field');
 const pages=[...root.querySelectorAll('[data-create-page]')],tabs=[...root.querySelectorAll('[data-create-tab]')];
 function activate(key){pages.forEach(p=>p.hidden=p.dataset.createPage!==key);tabs.forEach(b=>b.setAttribute('aria-selected',String(b.dataset.createTab===key))); }
 function sync(reset=false){
    const s=scope.value,n=s!=='global',u=s==='unit';nf.hidden=!n;uf.hidden=!u;network.disabled=!n;unit.disabled=!u;network.required=n;unit.required=u;
    for(const o of network.options){const hide=!!o.value&&s==='network'&&o.dataset.networkScope!=='1';o.disabled=hide;o.hidden=hide;}
    if(network.selectedOptions[0]?.disabled)network.value='';
    if(reset)unit.value='';
    for(const o of unit.options){const hide=!!o.value&&o.dataset.network!==network.value;o.disabled=hide;o.hidden=hide;}
    if(unit.selectedOptions[0]?.disabled)unit.value='';
 }
 tabs.forEach(b=>b.addEventListener('click',()=>activate(b.dataset.createTab)));
 root.querySelector('[data-next-permissions]').addEventListener('click',()=>activate('permissions'));
 scope.addEventListener('change',()=>sync());network.addEventListener('change',()=>sync(true));
 // Mostrar a aba de dados se houver um campo obrigatório inválido escondido.
 form.addEventListener('invalid',e=>{if(e.target.closest('[data-create-page="details"]'))activate('details');},true);
 sync();
})();
</script>
@include('roles._matrix-script')
@include('roles._fit')
@endsection
