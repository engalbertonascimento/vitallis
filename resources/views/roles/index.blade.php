@extends('layouts.app')
@section('title','Funções e Permissões | Vitallis')
@section('header','Funções e Permissões')
@section('subtitle','Seleção do contexto de configuração')
@section('content')
@include('roles._style')
<div class="vrp-shell">
    <div class="vrp-head">
        <h1>Selecionar contexto</h1>
        @if(auth()->user()->hasPermission('roles.manage'))
            <a class="vrp-btn vrp-btn-primary" href="{{ route('roles.create',array_filter(['network_id'=>$networkId])) }}">+ Nova função</a>
        @endif
    </div>
    @include('roles._errors')
    <section class="vrp-panel vrp-body">
        <form method="GET" action="{{ route('roles.list') }}" class="vrp-row" style="align-items:flex-end">
            <label class="vrp-field"><span>Rede</span>
                <select id="vrp-network" name="network_id" required>
                    <option value="">Selecione uma rede</option>
                    @foreach($networks as $network)
                        <option value="{{ $network->id }}" @selected((int)old('network_id',$networkId)===(int)$network->id)>{{ $network->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="vrp-field"><span>Unidade</span>
                <select id="vrp-unit" name="unit_id" required>
                    <option value="">Selecione uma unidade</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}" data-network="{{ $unit->network_id }}" @selected((int)old('unit_id',0)===(int)$unit->id)>{{ $unit->name }}{{ $unit->city?' · '.$unit->city:'' }}{{ $unit->state?' / '.$unit->state:'' }}</option>
                    @endforeach
                </select>
            </label>
            <button class="vrp-btn vrp-btn-primary" type="submit">Consultar funções</button>
        </form>
        <div style="margin-top:12px">@include('roles._legend')</div>
        @if($units->isEmpty())<p class="vrp-inline-note" style="margin-top:8px">Nenhuma unidade disponível neste contexto.</p>@endif
    </section>
</div>
<script>
(()=> {
 const network=document.getElementById('vrp-network'),unit=document.getElementById('vrp-unit');
 function filter(reset){if(reset)unit.value='';for(const o of unit.options){const hide=!!o.value&&o.dataset.network!==network.value;o.hidden=hide;o.disabled=hide;}if(unit.selectedOptions[0]?.disabled)unit.value='';}
 network.addEventListener('change',()=>filter(true));filter(false);
})();
</script>
@endsection
