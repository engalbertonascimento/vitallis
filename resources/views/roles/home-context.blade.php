@extends('layouts.app')
@section('title','Tela inicial | Vitallis')
@section('header','Funções e Permissões')
@section('subtitle','Tela inicial por função e unidade')
@section('content')
@include('roles._style')
<div class="vrp-shell">
    <div class="vrp-head">
        <h1>Central de Funções e Permissões</h1>
        <div class="vrp-actions">
            <a href="{{ route('roles.index',$query) }}" class="vrp-btn">Voltar para funções</a>
            @if(auth()->user()->hasPermission('roles.manage'))
                <a class="vrp-btn" href="{{ route('roles.create',$query) }}">+ Nova função</a>
            @endif
        </div>
    </div>
    @include('roles._errors')
    @include('roles._context-selector',['contextSection'=>'home'])
    <div class="vrp-toolbar vrp-mode-toolbar">
        <div class="vrp-actions" aria-label="Tipo de configuração">
            <a href="{{ route('roles.index',$query) }}" class="vrp-btn">Nesta unidade</a>
            <a href="{{ route('roles.index',['section'=>'home']+$query) }}" class="vrp-btn vrp-btn-primary" aria-current="page">Tela inicial</a>
        </div>
    </div>
    <section class="vrp-panel vrp-body vrp-muted">
        {{ !$networkId?'Selecione a rede.':(!$unit?'Selecione a unidade.':'Selecione a função para configurar a tela inicial.') }}
    </section>
</div>
@endsection
