@extends('layouts.app')

@section('title', 'Almoxarifado | Vitallis')
@section('header', 'Almoxarifado')
@section('subtitle', 'Gestão de materiais e estoque por unidade')

@section('content')

<style>
    /* Fundo escurecido */
    #warehouse-root [data-warehouse-panel] {
        position: fixed !important;
        inset: 0 !important;
        z-index: 9999 !important;
        background: rgba(15, 23, 42, 0.68) !important;
        backdrop-filter: blur(3px);
        align-items: center !important;
        justify-content: center !important;
        padding: 16px !important;
    }

    /* Modal fechado */
    #warehouse-root [data-warehouse-panel].hidden {
        display: none !important;
    }

    /* Modal aberto */
    #warehouse-root [data-warehouse-panel]:not(.hidden) {
        display: flex !important;
    }

    /* Caixa central */
    #warehouse-root [data-warehouse-panel] > div {
        width: 100% !important;
        max-width: 440px !important;
        max-height: 88vh !important;
        margin: auto !important;
        overflow: hidden !important;
        border-radius: 16px !important;
        background: #ffffff !important;
        box-shadow: 0 25px 70px rgba(0,0,0,.30) !important;
    }

    /* Conteudo rolavel */
    #warehouse-root [data-warehouse-panel] form > div:first-of-type {
        max-height: 60vh !important;
        overflow-y: auto !important;
    }

    /* Campos */
    #warehouse-root [data-warehouse-panel] input,
    #warehouse-root [data-warehouse-panel] select,
    #warehouse-root [data-warehouse-panel] textarea {
        width: 100%;
        box-sizing: border-box;
    }

    /* Botoes */
    #warehouse-root [data-warehouse-panel] button {
        cursor: pointer;
    }
</style>


<div id="warehouse-root" class="space-y-4">

    @if(! $unit)
        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-3 text-lg font-semibold text-slate-900">
                Selecione a unidade
            </h2>

            <form method="GET" action="{{ route('warehouse.index') }}">
                <select name="unit_id" required
                    class="w-full rounded-lg border border-slate-300 p-3 text-sm">
                    <option value="">Selecione</option>
                    @foreach($units as $availableUnit)
                        <option value="{{ $availableUnit->id }}">
                            {{ $availableUnit->name }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                    class="mt-3 rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white">
                    Acessar Almoxarifado
                </button>
            </form>
        </div>
    @else


    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">

        <div class="min-w-0 flex-1">
            <h2 class="font-semibold text-slate-900">{{ $unit->name }}</h2>
            <p class="text-xs text-slate-500">Estoque independente da unidade</p>
        </div>

        <form method="GET" action="{{ route('warehouse.index') }}">
            <select name="unit_id" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($units as $availableUnit)
                    <option value="{{ $availableUnit->id }}"
                        @selected($availableUnit->id === $unit->id)>
                        {{ $availableUnit->name }}
                    </option>
                @endforeach
            </select>
        </form>

        @if(auth()->user()->isVitallisAdmin())
            <button type="button" data-warehouse-tab="catalog"
                class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">
                Novo Material
            </button>
        @endif

        <button type="button" data-warehouse-tab="entry"
            class="rounded-lg border border-emerald-300 px-3 py-2 text-sm font-semibold text-emerald-700">
            Entrada
        </button>

        <button type="button" data-warehouse-tab="exit"
            class="rounded-lg border border-red-300 px-3 py-2 text-sm font-semibold text-red-700">
            Saída
        </button>
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- MODAL: NOVO MATERIAL --}}
    @if(auth()->user()->isVitallisAdmin())
        <section data-warehouse-panel="catalog"
            class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
            role="dialog" aria-modal="true">

            <div class="mx-auto w-full max-w-[440px] overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Novo Material</h3>
                    <button type="button" data-warehouse-close
                        class="text-slate-400 hover:text-slate-900">✕</button>
                </div>

                <form method="POST" action="{{ route('warehouse.items.store') }}">
                    @csrf

                    <div class="max-h-[65vh] space-y-3 overflow-y-auto p-5">
                        @foreach([
                            'code' => 'Código',
                            'name' => 'Nome do material',
                            'category' => 'Categoria',
                        ] as $field => $label)
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">
                                    {{ $label }}
                                </label>
                                <input name="{{ $field }}"
                                    @if($field !== 'category') required @endif
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        @endforeach

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Unidade de medida
                            </label>
                            <select name="unit_of_measure" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Selecione</option>
                                <option value="unit">Unidade</option>
                                <option value="box">Caixa</option>
                                <option value="package">Pacote</option>
                                <option value="liter">Litro</option>
                                <option value="kg">Quilograma</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Estoque mínimo
                            </label>
                            <input name="minimum_stock" type="number"
                                min="0" step="0.001" value="0" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4">
                        <button type="button" data-warehouse-close
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                            Salvar Material
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    {{-- MODAIS: ENTRADA E SAIDA --}}
    @foreach(['entry' => 'Entrada de Material', 'exit' => 'Saída de Material'] as $type => $title)
        <section data-warehouse-panel="{{ $type }}"
            class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
            role="dialog" aria-modal="true">

            <div class="mx-auto w-full max-w-[440px] overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">{{ $title }}</h3>
                    <button type="button" data-warehouse-close
                        class="text-slate-400 hover:text-slate-900">✕</button>
                </div>

                <form method="POST"
                    action="{{ route($type === 'entry' ? 'warehouse.entries.store' : 'warehouse.exits.store') }}">
                    @csrf

                    <input type="hidden" name="unit_id" value="{{ $unit->id }}">

                    <div class="max-h-[65vh] space-y-3 overflow-y-auto p-5">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Material
                            </label>
                            <select name="warehouse_item_id" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Selecione</option>
                                @foreach($items as $item)
                                    <option value="{{ $item->id }}">
                                        {{ $item->name }} ({{ $item->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Quantidade
                            </label>
                            <input name="quantity" type="number"
                                min="0.001" step="0.001" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Lote
                            </label>
                            <input name="batch_number"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Validade
                            </label>
                            <input name="expiration_date" type="date"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        @if($type === 'exit')
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">
                                    Destino / Localização interna
                                </label>

                                <input type="search"
                                    id="warehouse-location-search"
                                    placeholder="Pesquisar localização..."
                                    class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">

                                <select name="destination_service_location_id"
                                    id="warehouse-destination-location"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Selecione a localização</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->id }}">
                                            {{ $location->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">
                                    Recebido por
                                </label>

                                <input type="search"
                                    id="warehouse-receiver-search"
                                    placeholder="Pesquisar profissional..."
                                    class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">

                                <select name="received_by_user_id"
                                    id="warehouse-receiver"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Selecione o profissional</option>
                                    @foreach($locationUsers as $locationUser)
                                        <option
                                            value="{{ $locationUser->id }}"
                                            data-location="{{ $locationUser->service_location_id }}">
                                            {{ $locationUser->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">
                                    Finalidade
                                </label>
                                <input name="purpose" required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        @endif

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Motivo / Observações
                            </label>
                            <textarea name="reason" rows="2"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4">
                        <button type="button" data-warehouse-close
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                            Registrar {{ $type === 'entry' ? 'Entrada' : 'Saída' }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @endforeach

    {{-- ESTOQUE E MOVIMENTACOES --}}
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex items-center gap-1 border-b border-slate-200 bg-slate-50 px-3 pt-2">
            <button type="button" data-warehouse-view="stock"
                class="rounded-t-lg px-5 py-3 text-sm font-semibold text-emerald-800">
                Estoque Atual
            </button>

            <button type="button" data-warehouse-view="movements"
                class="rounded-t-lg px-5 py-3 text-sm font-semibold text-slate-500">
                Movimentações
            </button>
        </div>

        <div data-warehouse-content="stock" class="p-4">

            @if($stocks->isEmpty())
                <div class="flex items-center gap-3 rounded-lg border border-dashed border-slate-200 bg-slate-50 px-4 py-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-emerald-700">
                        ▣
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-slate-700">
                            Estoque ainda não iniciado
                        </p>
                        <p class="text-xs text-slate-500">
                            Registre uma entrada para visualizar os materiais desta unidade.
                        </p>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-3 text-left">Material</th>
                                <th class="px-3 py-3 text-left">Código</th>
                                <th class="px-3 py-3 text-right">Quantidade</th>
                                <th class="px-3 py-3 text-left">Unidade</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach($stocks as $stock)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-3 font-medium text-slate-800">
                                        {{ $stock->item?->name }}
                                    </td>
                                    <td class="px-3 py-3 text-slate-500">
                                        {{ $stock->item?->code }}
                                    </td>
                                    <td class="px-3 py-3 text-right font-semibold text-slate-900">
                                        {{ number_format((float) $stock->quantity, 3, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3 text-slate-500">
                                        {{ $stock->item?->unit_of_measure }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        </div>

        <div data-warehouse-content="movements" class="hidden p-4">

            @if($movements->isEmpty())
                <div class="flex items-center gap-3 rounded-lg border border-dashed border-slate-200 bg-slate-50 px-4 py-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-emerald-700">
                        ↔
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-slate-700">
                            Nenhuma movimentação registrada
                        </p>
                        <p class="text-xs text-slate-500">
                            As entradas e saídas desta unidade aparecerão aqui.
                        </p>
                    </div>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($movements as $movement)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-2 py-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $movement->item?->name }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ $movement->created_at->format('d/m/Y H:i') }}
                                    • {{ $movement->user?->name }}
                                </p>

                                @if($movement->movement_type === 'exit' && $movement->destination_name)
                                    <p class="mt-1 text-xs text-slate-600">
                                        Destino: {{ $movement->destination_name }}
                                        @if($movement->received_by)
                                            • Recebido por: {{ $movement->received_by }}
                                        @endif
                                        @if($movement->purpose)
                                            • Finalidade: {{ $movement->purpose }}
                                        @endif
                                    </p>
                                @endif
                            </div>

                            <span class="rounded-lg px-3 py-1 text-sm font-semibold
                                {{ $movement->movement_type === 'entry'
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'bg-red-50 text-red-700' }}">
                                {{ $movement->movement_type === 'entry' ? '+' : '-' }}
                                {{ number_format((float) $movement->quantity, 3, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>

    </section>

    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('warehouse-root');
    if (!root) return;

    const viewButtons = root.querySelectorAll('[data-warehouse-view]');
    const viewPanels = root.querySelectorAll('[data-warehouse-content]');

    viewButtons.forEach(button => {
        button.addEventListener('click', function () {
            const selected = button.dataset.warehouseView;

            viewPanels.forEach(panel => {
                panel.classList.toggle(
                    'hidden',
                    panel.dataset.warehouseContent !== selected
                );
            });

            viewButtons.forEach(tab => {
                const active = tab.dataset.warehouseView === selected;
                tab.classList.toggle('bg-white', active);
                tab.classList.toggle('text-emerald-800', active);
                tab.classList.toggle('text-slate-500', !active);
            });
        });
    });

    const buttons = root.querySelectorAll('[data-warehouse-tab]');
    const panels = root.querySelectorAll('[data-warehouse-panel]');

    function closeAll() {
        panels.forEach(panel => { panel.classList.add('hidden'); panel.classList.remove('flex'); });
    }

    buttons.forEach(button => {
        button.addEventListener('click', function () {
            closeAll();

            const panel = root.querySelector(
                `[data-warehouse-panel="${button.dataset.warehouseTab}"]`
            );

            if (panel) { panel.classList.remove('hidden'); panel.classList.add('flex'); }
        });
    });

    root.querySelectorAll('[data-warehouse-close]').forEach(button => {
        button.addEventListener('click', closeAll);
    });

    panels.forEach(panel => {
        panel.addEventListener('click', function (event) {
            if (event.target === panel) closeAll();
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAll();
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const location = document.getElementById('warehouse-destination-location');
    const receiver = document.getElementById('warehouse-receiver');
    const locationSearch = document.getElementById('warehouse-location-search');
    const receiverSearch = document.getElementById('warehouse-receiver-search');

    if (!location || !receiver) return;

    const locationOptions = [...location.options];
    const receiverOptions = [...receiver.options];

    function filterOptions(select, options, search, locationId = null) {
        const term = (search || '').toLocaleLowerCase('pt-BR');

        options.forEach(option => {
            if (!option.value) return;

            const matchesText = option.textContent
                .toLocaleLowerCase('pt-BR')
                .includes(term);

            const matchesLocation = locationId === null
                || option.dataset.location === locationId;

            option.hidden = !(matchesText && matchesLocation);
        });

        if (select.selectedOptions[0]?.hidden) {
            select.value = '';
        }
    }

    locationSearch?.addEventListener('input', function () {
        filterOptions(location, locationOptions, this.value);
        receiver.value = '';
        filterOptions(receiver, receiverOptions, receiverSearch?.value, location.value);
    });

    location.addEventListener('change', function () {
        receiver.value = '';
        filterOptions(receiver, receiverOptions, receiverSearch?.value, this.value);
    });

    receiverSearch?.addEventListener('input', function () {
        filterOptions(receiver, receiverOptions, this.value, location.value);
    });

    filterOptions(receiver, receiverOptions, '', '');
});

</script>

@endsection
