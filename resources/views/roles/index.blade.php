@extends('layouts.app')
@section('title','Funções e Permissões | Vitallis')
@section('header','Funções e Permissões')
@section('subtitle','Configuração de permissões por unidade')
@section('content')
@include('roles._style')
<div class="vrp-shell" @if($unit) data-fit data-role-list @endif>
    <div class="vrp-head">
        <h1>Central de Funções e Permissões</h1>
        @if(auth()->user()->hasPermission('roles.manage'))
            <a class="vrp-btn vrp-btn-primary" href="{{ route('roles.create',array_filter(['network_id'=>$networkId,'unit_id'=>$unit?->id,'q'=>$search,'page'=>$roles?->currentPage()])) }}">+ Nova função</a>
        @endif
    </div>
    @include('roles._errors')
    @include('roles._context-selector',['showRoleSelector'=>false])
    @if($unit)
        @include('roles.list')
    @else
        <div class="vrp-panel vrp-body vrp-muted">
            {{ !$networkId?'Selecione a rede para consultar suas unidades.':'Selecione uma unidade para consultar as funções disponíveis.' }}
        </div>
    @endif
</div>
@if($unit)@include('roles._fit')@endif
@endsection
