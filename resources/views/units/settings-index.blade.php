@extends('layouts.app')

@section('title', 'Configurações das Unidades | Vitallis')
@section('header', 'Configurações da Unidade')
@section('subtitle', 'Selecione uma unidade para configurar seu funcionamento')

@section('content')

<div class="space-y-5">

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">
            Unidades disponíveis
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Somente unidades sob sua administração estão disponíveis.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">

        @forelse($units as $unit)
            <a href="{{ route('unit-settings.edit', $unit) }}"
               class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-400 hover:shadow-md">

                <h3 class="font-semibold text-slate-900">
                    {{ $unit->name }}
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    {{ $unit->network?->name ?? 'Rede não informada' }}
                </p>

                <span class="mt-4 inline-block text-sm font-semibold text-emerald-700">
                    Configurar unidade →
                </span>
            </a>
        @empty
            <p class="text-sm text-slate-500">
                Nenhuma unidade disponível.
            </p>
        @endforelse

    </div>

</div>

@endsection
