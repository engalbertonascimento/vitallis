@extends('layouts.app')

@section('content')
@php
    $inventoryItems = $inventory->items;
    $total = $inventoryItems->count();
    $conferidos = $inventoryItems->filter(fn($item) => $item->counted_quantity !== null)->count();
    $pendentes = $total - $conferidos;

    $divergencias = $inventoryItems->filter(function ($item) {
        return $item->counted_quantity !== null
            && (float) $item->counted_quantity != (float) $item->system_quantity;
    })->count();

    $editable = in_array($inventory->status, ['open', 'counting']);
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-4 py-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Conferência do Inventário #{{ $inventory->id }}
            </h1>
            <p class="text-sm text-gray-500">
                Informe a quantidade física encontrada para cada material.
            </p>
        </div>

        <a href="{{ route('warehouse.inventories.index', ['unit' => $unit->id]) }}"
           class="rounded-lg border bg-white px-4 py-2 text-sm hover:bg-gray-50">
            Voltar aos Inventários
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

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Materiais</p>
            <p id="total" class="text-2xl font-bold text-gray-800">
                {{ $total }}
            </p>
        </div>

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Conferidos</p>
            <p id="conferidos" class="text-2xl font-bold text-emerald-700">
                {{ $conferidos }}
            </p>
        </div>

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Pendentes</p>
            <p id="pendentes" class="text-2xl font-bold text-amber-600">
                {{ $pendentes }}
            </p>
        </div>

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs text-gray-500">Divergências</p>
            <p id="divergencias" class="text-2xl font-bold text-red-600">
                {{ $divergencias }}
            </p>
        </div>

    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">

        <div class="border-b px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Contagem física dos materiais
            </h2>
            <p class="mt-1 text-xs text-gray-500">
                Preencha as quantidades encontradas. Informe zero quando não houver material físico.
                Campos vazios permanecem pendentes.
            </p>
        </div>

        <form method="POST"
              action="{{ route('warehouse.inventories.count', [
                  'unit' => $unit->id,
                  'inventory' => $inventory->id
              ]) }}"
              id="inventoryForm">

            @csrf
            @method('PUT')

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">

                    <thead class="border-b bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Material</th>
                            <th class="px-4 py-3 text-center">Sistema</th>
                            <th class="px-4 py-3 text-center">Contagem física</th>
                            <th class="px-4 py-3 text-center">Diferença</th>
                            <th class="px-4 py-3">Justificativa</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">

                        @forelse($inventoryItems as $item)
                            @php
                                $system = (float) $item->system_quantity;
                                $counted = old(
                                    "items.{$item->id}.counted_quantity",
                                    $item->counted_quantity
                                );
                                $reason = old(
                                    "items.{$item->id}.reason",
                                    $item->reason
                                );
                            @endphp

                            <tr class="inventory-row hover:bg-gray-50"
                                data-system="{{ $system }}">

                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-800">
                                        {{ $item->item->name ?? 'Material #' . $item->warehouse_item_id }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-center font-semibold text-gray-700">
                                    {{ number_format($system, 2, ',', '.') }}
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        name="items[{{ $item->id }}][counted_quantity]"
                                        value="{{ $counted }}"
                                        {{ !$editable ? 'disabled' : '' }}
                                        class="count-input w-28 rounded-lg border-gray-300 text-center text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                        placeholder="Pendente">
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <span class="difference inline-flex rounded-lg px-3 py-1 text-xs font-semibold">
                                        Pendente
                                    </span>
                                </td>

                                <td class="px-4 py-3">
                                    <select
                                        name="items[{{ $item->id }}][reason]"
                                        {{ !$editable ? 'disabled' : '' }}
                                        class="reason-input w-full min-w-44 rounded-lg border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">

                                        <option value="">Sem justificativa</option>

                                        @foreach([
                                            'Consumo sem baixa',
                                            'Entrada não registrada',
                                            'Perda ou avaria',
                                            'Erro de contagem',
                                            'Outro'
                                        ] as $option)
                                            <option value="{{ $option }}"
                                                @selected($reason == $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach

                                    </select>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-gray-500">
                                    Nenhum material registrado neste inventário.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t bg-gray-50 px-5 py-4">

                <p class="text-xs text-gray-500">
                    A conferência não altera automaticamente os saldos do estoque.
                </p>

                @if($editable && $total > 0)
                    <button type="submit"
                        class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                        Salvar Conferência
                    </button>
                @endif

            </div>

        </form>

    </div>

    <div class="flex flex-wrap justify-end gap-3">

        @if($inventory->status === 'open'
            && auth()->user()->hasPermission('warehouse.inventory.submit'))

            <form method="POST"
                  action="{{ route('warehouse.inventories.submit', [
                      'unit' => $unit->id,
                      'inventory' => $inventory->id
                  ]) }}"
                  onsubmit="return confirm('Concluir a conferência? Após concluir, a contagem ficará bloqueada.')">
                @csrf

                <button type="submit"
                    class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    Concluir Conferência
                </button>
            </form>
        @endif

        @if($inventory->status === 'pending_approval'
            && auth()->user()->hasPermission('warehouse.inventory.approve')
            && (int) $inventory->created_by_user_id !== (int) auth()->id())

            <form method="POST"
                  action="{{ route('warehouse.inventories.approve', [
                      'unit' => $unit->id,
                      'inventory' => $inventory->id
                  ]) }}"
                  onsubmit="return confirm('Aprovar este inventário? A aprovação não altera os saldos do estoque.')">
                @csrf

                <button type="submit"
                    class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                    Aprovar Inventário
                </button>
            </form>
        @endif

        @if($inventory->status === 'approved')
            <div class="rounded-lg bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700">
                Inventário aprovado
                @if($inventory->completed_at)
                    em {{ $inventory->completed_at->format('d/m/Y H:i') }}
                @endif
            </div>
        @endif

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const rows = document.querySelectorAll('.inventory-row');

    function atualizar() {
        let conferidos = 0;
        let divergencias = 0;

        rows.forEach(row => {
            const system = Number(row.dataset.system);
            const input = row.querySelector('.count-input');
            const badge = row.querySelector('.difference');
            const reason = row.querySelector('.reason-input');

            const raw = input.value.trim();

            badge.className =
                'difference inline-flex rounded-lg px-3 py-1 text-xs font-semibold';

            if (raw === '' || !Number.isFinite(Number(raw)) || Number(raw) < 0) {
                badge.textContent = 'Pendente';
                badge.classList.add('bg-gray-100', 'text-gray-500');
                reason.required = false;
                return;
            }

            conferidos++;

            const count = Number(raw);
            const difference = Math.round((count - system) * 100) / 100;

            if (difference === 0) {
                badge.textContent = 'Conforme';
                badge.classList.add('bg-green-100', 'text-green-700');
                reason.required = false;
            } else {
                divergencias++;

                badge.textContent =
                    (difference > 0 ? '+' : '') +
                    difference.toLocaleString('pt-BR', {
                        maximumFractionDigits: 2
                    });

                badge.classList.add('bg-red-100', 'text-red-700');
                reason.required = true;
            }
        });

        document.getElementById('conferidos').textContent = conferidos;
        document.getElementById('pendentes').textContent = rows.length - conferidos;
        document.getElementById('divergencias').textContent = divergencias;
    }

    rows.forEach(row => {
        row.querySelector('.count-input').addEventListener('input', atualizar);
    });

    atualizar();
});
</script>
@endsection
