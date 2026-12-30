@extends('layouts.app')
@section('title', 'Especialidades | Vitallis')
@section('header', 'Especialidades')
@section('subtitle', 'Gerenciamento das especialidades')
@section('content')
<div id="va-list" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-2">
            <a href="{{ route('registries.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">← Voltar para demais cadastros</a>
            <h1 class="text-2xl font-semibold text-slate-900">Especialidades</h1>
        </div>
        @if(auth()->user()->hasPermission('specialties.manage'))
            <a href="{{ route('specialties.create') }}" class="inline-flex justify-center rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800">Nova especialidade</a>
        @endif
    </div>
    @if($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="va-search rounded-xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('specialties.index') }}" class="flex flex-wrap gap-3">

            <div class="flex-1 min-w-0">
                <label for="search" class="sr-only">Pesquisar</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Pesquisar por nome, código ou descrição..." class="w-full rounded-lg border border-slate-300 px-4 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
            </div>

            <button type="submit" class="aux-button">Pesquisar</button>
            @if($search !== '')
                <a href="{{ route('specialties.index') }}" class="text-sm text-slate-500">Limpar</a>
            @endif
        </form>
    </div>
    <div class="va-table overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Especialidade</th>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Código</th>
                        <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($specialties as $item)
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

                        <td class="text-slate-600">{{ $item->code ?: 'Não informado' }}</td>

                        <td><span class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ $item->active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $item->active ? 'Ativa' : 'Inativa' }}</span></td>
                        <td>
                            @if(auth()->user()->hasPermission('specialties.manage'))
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('specialties.edit', $item) }}" class="aux-button">Editar</a>
                                    <form method="POST" action="{{ route('specialties.toggle-status', $item) }}">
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
                    <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-slate-600">Nenhum registro encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.administrative-list-pages', ['paginator' => $specialties, 'label' => 'especialidades'])
    </div>

</div>
@include('partials.administrative-list-style')
@include('partials.auxiliary-list-style')
@endsection
