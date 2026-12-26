@extends('layouts.app')
@section('title','Funções | Vitallis')
@section('header','Funções e Permissões')
@section('subtitle','Funções disponíveis no contexto selecionado')
@section('content')
@include('roles._style')
<div class="vrp-shell" data-fit>
    <div class="vrp-head">
        <a class="vrp-link" href="{{ route('roles.index',['network_id'=>$unit->network_id]) }}">← Alterar contexto</a>
        <div class="vrp-context"><strong>{{ $unit->name }}</strong><span>{{ $unit->network?->name }}</span><span>Configuração por unidade</span></div>
    </div>
    @include('roles._errors')
    <div class="vrp-toolbar">
        <div class="vrp-row"><h1 style="font-size:19px;font-weight:650">Funções disponíveis</h1><span class="vrp-badge">{{ $roles->total() }}</span></div>
        <div class="vrp-actions">
            <form class="vrp-search" method="GET" action="{{ route('roles.list') }}">
                <input type="hidden" name="network_id" value="{{ $unit->network_id }}"><input type="hidden" name="unit_id" value="{{ $unit->id }}">
                <input aria-label="Buscar por nome da função" type="search" name="q" maxlength="120" placeholder="Buscar função" value="{{ $search }}">
                <button type="submit" class="vrp-btn">Buscar</button>
                @if($search!=='')<a class="vrp-link" href="{{ route('roles.list',['network_id'=>$unit->network_id,'unit_id'=>$unit->id]) }}">Limpar</a>@endif
            </form>
            @if(auth()->user()->hasPermission('roles.manage'))
                <a class="vrp-btn vrp-btn-primary" href="{{ route('roles.create',['network_id'=>$unit->network_id,'unit_id'=>$unit->id,'q'=>$search,'page'=>$roles->currentPage()]) }}">+ Função nesta unidade</a>
            @endif
        </div>
    </div>
    <section class="vrp-panel vrp-scroll">
        <table class="vrp-table">
            <thead><tr><th>Função ↑</th><th>Escopo</th><th>Permissões padrão</th><th>Configuração</th></tr></thead>
            <tbody>
            @forelse($roles as $role)
                <tr>
                    <td><div class="vrp-role-name">{{ $role->name }}</div>@if($role->description)<small class="vrp-role-desc">{{ $role->description }}</small>@endif</td>
                    <td><span class="vrp-badge" data-scope="{{ $role->scope_type }}">{{ ['global'=>'Global','network'=>'Rede','unit'=>'Unidade'][$role->scope_type] }}</span> @if($role->system)<span class="vrp-badge">Sistema</span>@endif</td>
                    <td>{{ $role->permissions_count }}</td>
                    <td><a class="vrp-btn" href="{{ route('roles.edit',['role'=>$role->id,'network_id'=>$unit->network_id,'unit_id'=>$unit->id,'q'=>$search,'page'=>$roles->currentPage()]) }}">Configurar permissões</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="vrp-empty">Nenhuma função encontrada neste contexto.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <footer class="vrp-footer">
        <span class="vrp-muted">{{ $roles->firstItem()??0 }}–{{ $roles->lastItem()??0 }} de {{ $roles->total() }} funções</span>
        <nav class="vrp-pager" aria-label="Paginação das funções">
            @if($roles->previousPageUrl())<a href="{{ $roles->previousPageUrl() }}">Anterior</a>@else<span>Anterior</span>@endif
            @for($p=max(1,$roles->currentPage()-2);$p<=min($roles->lastPage(),$roles->currentPage()+2);$p++)
                @if($p===$roles->currentPage())<span aria-current="page">{{ $p }}</span>@else<a href="{{ $roles->url($p) }}">{{ $p }}</a>@endif
            @endfor
            @if($roles->nextPageUrl())<a href="{{ $roles->nextPageUrl() }}">Próxima</a>@else<span>Próxima</span>@endif
        </nav>
    </footer>
</div>
@include('roles._fit')
@endsection
