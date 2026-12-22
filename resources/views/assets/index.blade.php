@extends('layouts.app')

@section('content')
@php
    $canCreateAsset = auth()->user()->hasPermission(
        'assets.create',
        (int) $unit->network_id,
        (int) $unit->id
    );

    $assetCollection = $assets->getCollection();

    $total = $assets->total();
    $activeCount = $assetCollection->where('status', 'active')->count();
    $maintenanceCount = $assetCollection->where('status', 'maintenance')->count();
    $inactiveCount = $assetCollection->where('status', 'inactive')->count();
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-4 py-6">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Bens Patrimoniais
            </h1>
            <p class="text-sm text-gray-500">
                {{ $unit->name }}
            </p>
        </div>

        @if($canCreateAsset)
            <button type="button"
                    id="openAssetModal"
                    class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                + Novo Bem
            </button>
        @endif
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

    {{-- Indicadores --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">

        @foreach([
            ['label' => 'Total de bens', 'value' => $total, 'color' => 'text-gray-800'],
            ['label' => 'Em uso nesta página', 'value' => $activeCount, 'color' => 'text-emerald-700'],
            ['label' => 'Manutenção nesta página', 'value' => $maintenanceCount, 'color' => 'text-amber-600'],
            ['label' => 'Inativos nesta página', 'value' => $inactiveCount, 'color' => 'text-red-600'],
        ] as $card)
            <div class="rounded-xl border bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-bold {{ $card['color'] }}">
                    {{ $card['value'] }}
                </p>
            </div>
        @endforeach

    </div>

    {{-- Consulta --}}
    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
            <div>
                <h2 class="font-semibold text-gray-800">Relação de bens</h2>
                <p class="text-xs text-gray-500">
                    Consulte os bens patrimoniais cadastrados nesta unidade.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <input type="search"
                       id="assetSearch"
                       placeholder="Pesquisar nesta página..."
                       class="w-56 rounded-lg border-gray-300 text-sm">

                <select id="assetStatusFilter"
                        class="rounded-lg border-gray-300 text-sm">
                    <option value="">Todas as situações</option>
                    <option value="active">Em uso</option>
                    <option value="maintenance">Manutenção</option>
                    <option value="inactive">Inativo</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Patrimônio</th>
                        <th class="px-4 py-3">Descrição</th>
                        <th class="px-4 py-3">Categoria</th>
                        <th class="px-4 py-3">Localização</th>
                        <th class="px-4 py-3">Conservação</th>
                        <th class="px-4 py-3">Situação</th>
                    </tr>
                </thead>

                <tbody id="assetTableBody" class="divide-y">

                    @forelse($assets as $asset)
                        @php
                            $statusLabels = [
                                'active' => 'Em uso',
                                'maintenance' => 'Manutenção',
                                'inactive' => 'Inativo',
                            ];

                            $conditionLabels = [
                                'good' => 'Bom',
                                'regular' => 'Regular',
                                'damaged' => 'Danificado',
                            ];
                        @endphp

                        <tr class="asset-row hover:bg-gray-50"
                            data-status="{{ $asset->status }}"
                            data-search="{{ strtolower($asset->asset_number.' '.$asset->name.' '.$asset->category.' '.$asset->serial_number.' '.$asset->location) }}">

                            <td class="px-4 py-3 font-semibold text-emerald-800">
                                {{ $asset->asset_number }}
                            </td>

                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-800">
                                    {{ $asset->name }}
                                </div>
                                <div class="text-xs text-gray-400">
                                    {{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) }}
                                </div>
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                {{ $asset->category ?: 'Não informada' }}
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                {{ $asset->location ?: 'Não informada' }}
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                {{ $conditionLabels[$asset->condition] ?? $asset->condition }}
                            </td>

                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $asset->status === 'active'
                                        ? 'bg-emerald-100 text-emerald-700'
                                        : ($asset->status === 'maintenance'
                                            ? 'bg-amber-100 text-amber-700'
                                            : 'bg-gray-100 text-gray-600') }}">
                                    {{ $statusLabels[$asset->status] ?? $asset->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-500">
                                Nenhum bem patrimonial cadastrado.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        <div class="border-t px-5 py-3">
            {{ $assets->links() }}
        </div>
    </div>
</div>

{{-- Modal de cadastro --}}
@if($canCreateAsset)
<div id="assetModal"
     class="fixed inset-0 z-[9999] hidden items-center justify-center overflow-y-auto bg-black/60 p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="assetModalTitle">

    <div class="relative my-auto flex w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
         style="max-height:calc(100dvh - 32px)">

        <div class="flex items-center justify-between border-b px-5 py-4">
            <div>
                <h2 id="assetModalTitle" class="text-lg font-bold text-gray-800">
                    Novo Bem Patrimonial
                </h2>
                <p class="text-xs text-gray-500">{{ $unit->name }}</p>
            </div>

            <button type="button" id="closeAssetModal"
                    aria-label="Fechar cadastro"
                    class="rounded-lg px-3 py-1 text-xl text-gray-500 hover:bg-gray-100">
                &times;
            </button>
        </div>

        <form method="POST"
              action="{{ route('assets.store', $unit) }}"
              class="flex min-h-0 flex-1 flex-col">

            @csrf

            <div class="grid grid-cols-1 gap-3 overflow-y-auto p-5 md:grid-cols-3">

                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Descrição do bem *
                    </label>
                    <input name="name" required value="{{ old('name') }}"
                           placeholder="Ex.: Computador Dell OptiPlex"
                           class="w-full rounded-lg border-gray-300 text-sm">
                </div>

                @foreach([
                    'category' => 'Categoria',
                    'brand' => 'Marca',
                    'model' => 'Modelo',
                    'serial_number' => 'Número de série',
                    'location' => 'Localização / Setor'
                ] as $field => $label)
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-600">
                            {{ $label }}
                        </label>
                        <input name="{{ $field }}"
                               value="{{ old($field) }}"
                               class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                @endforeach

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Numeração
                    </label>
                    <select name="number_origin" id="number_origin"
                            class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="existing" @selected(old('number_origin') === 'existing')>
                            Número existente
                        </option>
                        <option value="generated" @selected(old('number_origin') === 'generated')>
                            Gerar automaticamente
                        </option>
                    </select>
                </div>

                <div id="number_container">
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Número patrimonial
                    </label>
                    <input name="asset_number" id="asset_number"
                           value="{{ old('asset_number') }}"
                           class="w-full rounded-lg border-gray-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Conservação
                    </label>
                    <select name="condition" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="good">Bom</option>
                        <option value="regular">Regular</option>
                        <option value="damaged">Danificado</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Situação
                    </label>
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="active">Em uso</option>
                        <option value="maintenance">Manutenção</option>
                        <option value="inactive">Inativo</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Data de aquisição
                    </label>
                    <input type="date" name="acquired_at"
                           value="{{ old('acquired_at') }}"
                           class="w-full rounded-lg border-gray-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Valor de aquisição
                    </label>
                    <input type="number" min="0" step="0.01"
                           name="acquisition_value"
                           value="{{ old('acquisition_value') }}"
                           class="w-full rounded-lg border-gray-300 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-xs font-semibold text-gray-600">
                        Observações
                    </label>
                    <textarea name="notes" rows="2"
                              class="w-full rounded-lg border-gray-300 text-sm">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t bg-gray-50 px-5 py-4">
                <button type="button" id="cancelAssetModal"
                        class="rounded-lg border px-5 py-2 text-sm text-gray-600 hover:bg-gray-100">
                    Cancelar
                </button>

                <button type="submit"
                        class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                    Cadastrar Bem
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('assetModal');
    const openButton = document.getElementById('openAssetModal');
    const closeButton = document.getElementById('closeAssetModal');
    const cancelButton = document.getElementById('cancelAssetModal');

    function openModal() {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    openButton?.addEventListener('click', openModal);
    closeButton?.addEventListener('click', closeModal);
    cancelButton?.addEventListener('click', closeModal);

    modal?.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });

    const origin = document.getElementById('number_origin');
    const numberContainer = document.getElementById('number_container');
    const number = document.getElementById('asset_number');

    function toggleNumber() {
        if (!origin || !numberContainer || !number) return;

        const existing = origin.value === 'existing';
        numberContainer.classList.toggle('hidden', !existing);
        number.disabled = !existing;
        number.required = existing;
    }

    origin?.addEventListener('change', toggleNumber);
    toggleNumber();

    const search = document.getElementById('assetSearch');
    const status = document.getElementById('assetStatusFilter');
    const rows = document.querySelectorAll('.asset-row');

    function filterRows() {
        const query = (search?.value || '').toLocaleLowerCase('pt-BR').trim();
        const selectedStatus = status?.value || '';

        rows.forEach(row => {
            const matchesSearch = row.dataset.search.includes(query);
            const matchesStatus = !selectedStatus || row.dataset.status === selectedStatus;
            row.classList.toggle('hidden', !(matchesSearch && matchesStatus));
        });
    }

    search?.addEventListener('input', filterRows);
    status?.addEventListener('change', filterRows);

    @if($errors->any() && $canCreateAsset)
        openModal();
    @endif
});
</script>
@endsection
