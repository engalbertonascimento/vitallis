@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-4 py-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Inventários
            </h1>
            <p class="text-sm text-gray-500">
                Controle e conferência física dos materiais do almoxarifado.
            </p>
        </div>

        <a href="{{ route('warehouse.index') }}"
           class="rounded-lg border bg-white px-4 py-2 text-sm hover:bg-gray-50">
            Voltar ao Estoque
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-lg bg-green-50 p-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="rounded-xl border bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-gray-800">
                    Inventários da unidade
                </h2>
                <p class="text-xs text-gray-500">
                    Abra um inventário para registrar a contagem física.
                </p>
            </div>

            <form method="POST"
                  action="{{ route('warehouse.inventories.store', ['unit' => $unit->id]) }}"
                  onsubmit="return confirm('Deseja abrir um novo inventário?')">
                @csrf

                <button type="submit"
                    class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800">
                    + Novo Inventário
                </button>
            </form>
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Inventário</th>
                        <th class="px-4 py-3">Abertura</th>
                        <th class="px-4 py-3">Situação</th>
                        <th class="px-4 py-3 text-right">Ação</th>
                    </tr>
                </thead>

                <tbody class="divide-y">
                    @forelse($inventories as $inventory)
                        @php
                            $status = $inventory->status ?? 'open';

                            $labels = [
                                'open' => 'Aberto',
                                'counting' => 'Em conferência',
                                'pending_approval' => 'Aguardando aprovação',
                                'approved' => 'Aprovado',
                                'finished' => 'Finalizado',
                            ];

                            $editable = in_array($status, ['open', 'counting']);
                        @endphp

                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-semibold text-gray-800">
                                #{{ $inventory->id }}
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                {{ $inventory->created_at?->format('d/m/Y H:i') }}
                            </td>

                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $editable
                                        ? 'bg-amber-100 text-amber-800'
                                        : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $labels[$status] ?? ucfirst($status) }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('warehouse.inventories.show', [
                                    'unit' => $unit->id,
                                    'inventory' => $inventory->id
                                ]) }}"
                                   class="inline-flex rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                    {{ $editable ? 'Conferir' : 'Visualizar' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center">
                                <div class="font-medium text-gray-600">
                                    Nenhum inventário encontrado.
                                </div>
                                <p class="mt-1 text-sm text-gray-400">
                                    Clique em Novo Inventário para iniciar.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
