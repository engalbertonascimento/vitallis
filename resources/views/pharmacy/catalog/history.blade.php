@extends('layouts.app')
@section('title', 'Histórico | Vitallis')
@section('header', 'Cadastros auxiliares')
@section('subtitle', 'Farmácia · Histórico')
@section('content')
@include('pharmacy.ui')
@php
    $labels=['created'=>'Criado','edited'=>'Editado','validated'=>'Validado','activated'=>'Reativado','inactivated'=>'Inativado'];
    $fields=['name'=>'Nome','code'=>'Código / sigla','identifier'=>'Identificação','email'=>'E-mail','phone'=>'Telefone','description'=>'Descrição','status'=>'Situação'];
    $statuses=\App\Services\PharmacyCatalog::STATUS;
@endphp
<div class="vt-pharmacy-ui vac">
    <div class="vac-grid">
    @include('pharmacy.catalog._config-tabs')
    <div class="vac-panel space-y-3">
    <div class="flex items-center justify-between gap-3"><h1 class="text-xl font-semibold text-slate-900">{{ $row->name }}</h1><a href="{{ route('pharmacy.catalog.index',$kind) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm">Voltar</a></div>
    <h2 class="text-sm font-medium text-slate-500">Dados do cadastro · Somente leitura</h2>
    <section class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-3">
        @foreach($fields as $key=>$label)
            @if(!in_array($key,['identifier','email','phone'],true)||($key==='identifier'&&in_array($kind,['fabricantes','fornecedores'],true))||($kind==='fornecedores'&&in_array($key,['email','phone'],true)))
            <div><div class="mb-1 text-xs font-medium text-slate-600">{{ $label }}</div><div class="break-words rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $key==='status'?($statuses[$row->$key]??$row->$key):($row->$key?:'Não informado') }}</div></div>
            @endif
        @endforeach
    </section>
    <section class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 class="mb-3 text-sm font-semibold text-slate-900">Histórico de alterações</h2>
        @forelse($events as $event)
            <details class="mb-2 rounded-lg border border-slate-200"><summary class="cursor-pointer px-3 py-2 text-sm">{{ $labels[$event->action]??$event->action }} · {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d/m/Y H:i') }} · {{ $event->actor_name }} · {{ $event->role_name }} · {{ $event->unit_name }}</summary>
                <div class="space-y-1 border-t border-slate-200 px-3 py-2 text-sm">
                    <?php $before=json_decode($event->before??'{}',true); ?>
                    <?php $after=json_decode($event->after,true); ?>
                    @foreach($fields as $key=>$label)
                        @if(($before[$key]??null)!==($after[$key]??null))
                        <p class="break-words"><b>{{ $label }}:</b> {{ $key==='status'?($statuses[$before[$key]??'']??'—'):($before[$key]??'—') }} → {{ $key==='status'?($statuses[$after[$key]??'']??'—'):($after[$key]??'—') }}</p>
                        @endif
                    @endforeach
                </div>
            </details>
        @empty<p class="text-sm text-slate-500">Sem alterações registradas.</p>@endforelse
        {{ $events->links() }}
    </section>
</div>
    </div>
</div>
@endsection
