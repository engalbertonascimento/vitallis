@extends('layouts.app')
@section('title', 'Locais de atendimento | Vitallis')
@section('header', 'Locais de atendimento')
@section('subtitle', 'Estrutura física da unidade')
@section('content')
<div id="va-list" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-2">
            <a href="{{ route('registries.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">← Voltar para demais cadastros</a>
            <h1 class="text-2xl font-semibold text-slate-900">Locais de atendimento</h1>
        </div>
        @if($unit && auth()->user()->hasPermission('service_locations.manage'))
            <a href="{{ route('service-locations.create', $scope) }}" class="inline-flex justify-center rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800">Novo local</a>
        @endif
    </div>
    @if($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    @if($global)
        <section class="va-search rounded-xl border border-slate-200 bg-white shadow-sm" aria-label="Contexto administrativo">
            <div class="aux-context">
                <form method="GET" action="{{ route('service-locations.index') }}">
                    <div>
                        <label for="network_id">Rede</label>
                        <select id="network_id" name="network_id" class="aux-select" onchange="this.form.requestSubmit()" autocomplete="off">
                            <option value="">Selecione uma rede</option>
                            @foreach($networks as $network)
                                <option value="{{ $network->id }}" @selected($networkId === $network->id)>{{ $network->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button class="aux-button" type="submit">Selecionar rede</button></noscript>
                </form>
                <form method="GET" action="{{ route('service-locations.index') }}">
                    <input type="hidden" name="network_id" value="{{ $networkId }}">
                    <div>
                        <label for="unit_id">Unidade</label>
                        <select id="unit_id" name="unit_id" class="aux-select" @disabled(!$networkId) onchange="this.form.requestSubmit()" autocomplete="off">
                            <option value="">Selecione uma unidade</option>
                            @foreach($units as $option)
                                <option value="{{ $option->id }}" @selected($unit?->id === $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button class="aux-button" type="submit" @disabled(!$networkId)>Consultar unidade</button></noscript>
                </form>
            </div>
            @if($networkId && $units->isEmpty())
                <p class="mt-2 text-sm text-slate-500">Nenhuma unidade ativa nesta rede.</p>
            @endif
        </section>
    @else
        <p class="text-sm text-slate-600">{{ $unit->network->name }} · {{ $unit->name }}</p>
    @endif
    @if(!$unit)
        <div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Selecione uma rede e uma unidade para consultar os locais de atendimento.</div>
    @else

    <div class="va-search rounded-xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('service-locations.index') }}" class="flex flex-wrap gap-3">
            @foreach($scope as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach

            <div class="flex-1 min-w-0">
                <label for="search" class="sr-only">Pesquisar</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Pesquisar por nome, código ou descrição..." class="w-full rounded-lg border border-slate-300 px-4 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
            </div>
            <label for="type" class="sr-only">Tipo</label>
            <select id="type" name="type" class="aux-select aux-type">
                <option value="">Todos os tipos</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="aux-button">Pesquisar</button>
            @if($search !== '' || $type !== '')
                <a href="{{ route('service-locations.index', $scope) }}" class="text-sm text-slate-500">Limpar</a>
            @endif
        </form>
    </div>
    <div class="va-table overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Local</th>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tipo</th>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Código</th>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Local superior</th>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($locations as $item)
                    <tr class="hover:bg-slate-50">
                        <td>
                            <div class="va-identity">
                                <span class="va-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}</span>
                                <div class="va-name">
                                    <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                    @if($item->description)<p class="aux-description text-slate-500" title="{{ $item->description }}">{{ $item->description }}</p>@endif
                                </div>
                            </div>
                        </td>
                        <td><span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $types[$item->type] ?? $item->type }}</span></td>

                        <td class="text-slate-600">{{ $item->code ?: 'Não informado' }}</td>
                        <td>{{ $item->parent?->name ?? 'Raiz da unidade' }}</td>

                        <td><span class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ $item->active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $item->active ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            @if(auth()->user()->hasPermission('service_locations.manage'))
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('service-locations.edit', ['serviceLocation' => $item] + $scope) }}" class="aux-button">Editar</a>
                                    <form method="POST" action="{{ route('service-locations.toggle-status', ['serviceLocation' => $item] + $scope) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg text-sm font-medium {{ $item->active ? 'text-red-600 hover:bg-red-50' : 'text-emerald-700 hover:bg-emerald-50' }}">{{ $item->active ? 'Desativar' : 'Ativar' }}</button>
                                    </form>
                                </div>
                            @else
                                <span class="block text-right text-sm text-slate-400">Somente leitura</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-slate-600">Nenhum registro encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.administrative-list-pages', ['paginator' => $locations, 'label' => 'locais de atendimento'])
    </div>
    @endif
</div>
@include('partials.administrative-list-style')
@include('partials.auxiliary-list-style')
@endsection
