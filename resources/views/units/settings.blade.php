@extends('layouts.app')

@section('title', 'Configurações da Unidade | Vitallis')
@section('header', 'Configurações da Unidade')
@section('subtitle', $unit->name)

@section('content')

@php
    $sections = [
        'Funcionamento' => [
            'operates_24h' => 'Atendimento 24 horas',
            'operates_on_holidays' => 'Funciona em feriados',
            'accepts_walk_ins' => 'Demanda espontânea',
            'accepts_appointments' => 'Atendimento por agendamento',
        ],
        'Estrutura e Serviços' => [
            'has_pharmacy' => 'Farmácia',
            'has_warehouse' => 'Almoxarifado',
            'has_laboratory' => 'Laboratório',
            'has_vaccination_room' => 'Sala de vacinação',
            'has_procedure_room' => 'Sala de procedimentos',
            'has_dressing_room' => 'Sala de curativos',
            'has_observation_room' => 'Sala de observação',
            'has_beds' => 'Leitos',
            'has_consulting_rooms' => 'Consultórios',
            'has_reception' => 'Recepção',
            'has_nursing_room' => 'Sala de enfermagem',
        ],
        'Recursos Operacionais' => [
            'has_inventory_control' => 'Controle de estoque',
            'has_medication_dispensing' => 'Dispensação de medicamentos',
            'has_material_control' => 'Controle de materiais',
            'has_equipment_management' => 'Gestão de equipamentos',
        ],
        'Fluxo assistencial' => [
            'requires_nursing_triage' => 'Exigir triagem de enfermagem',
            'requires_nursing_before_medical' => 'Exigir acolhimento antes do atendimento médico',
            'requires_clinical_record_before_completion' => 'Exigir registro clínico antes de finalizar',
        ],
    ];

    $weekdays = [
        1 => 'Segunda-feira',
        2 => 'Terça-feira',
        3 => 'Quarta-feira',
        4 => 'Quinta-feira',
        5 => 'Sexta-feira',
        6 => 'Sábado',
        0 => 'Domingo',
    ];

    $savedHours = \App\Models\UnitOperatingHour::query()
        ->where('unit_id', $unit->id)
        ->get()
        ->keyBy('weekday');
@endphp

<div id="unit-settings-root" class="mx-auto max-w-7xl space-y-2">

    {{-- Identificação --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-2 shadow-sm">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                {{ $unit->name }}
            </h2>
            <p class="text-xs text-slate-500">
                Configurações operacionais da unidade
            </p>
        </div>

        <span id="settings-status"
            class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
            Sem alterações
        </span>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST"
        action="{{ route('unit-settings.update', $unit) }}"
        id="unit-settings-form"
        class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PUT')

        {{-- Abas --}}
        <div class="flex gap-1 overflow-x-auto border-b border-slate-200 bg-slate-50 px-3 pt-3">
            @foreach(array_keys($sections) as $section)
                <button type="button"
                    data-settings-tab="{{ $loop->index }}"
                    class="whitespace-nowrap rounded-t-lg px-5 py-3 text-sm font-semibold text-slate-600 transition">
                    {{ $section }}
                </button>
            @endforeach
        </div>

        {{-- Conteúdo --}}
        <div class="p-3 sm:p-4">

            @foreach($sections as $section => $fields)
                <section data-settings-panel="{{ $loop->index }}"
                    class="{{ $loop->first ? '' : 'hidden' }} space-y-5">

                    <div>
                        <h3 class="text-base font-semibold text-slate-900">
                            {{ $section }}
                        </h3>
                        <p class="text-xs text-slate-500">
                            @if($section === 'Fluxo assistencial')
                                Defina as exigências para iniciar e finalizar atendimentos nesta unidade.
                                Se qualquer exigência de enfermagem estiver ativa, o início exige acolhimento vinculado ao atendimento.
                            @elseif($section === 'Funcionamento')
                                O expediente orienta grades e agendamentos. Horários fora da faixa exigem confirmação. A modalidade 24 horas dispensa essa verificação.
                            @else
                                Defina os recursos e condições de funcionamento desta unidade.
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                        @foreach($fields as $field => $label)
                            <label class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                <span class="text-xs font-medium text-slate-700">
                                    {{ $label }}
                                </span>

                                <select name="{{ $field }}"
                                    class="shrink-0 rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-xs">
                                    <option value="1"
                                        @selected(old($field, $settings->{$field} ?? false) == 1)>
                                        Sim
                                    </option>
                                    <option value="0"
                                        @selected(old($field, $settings->{$field} ?? false) == 0)>
                                        Não
                                    </option>
                                </select>
                            </label>
                        @endforeach
                    </div>

                    @if($section === 'Funcionamento')
                        <div class="rounded-lg border border-slate-200">

                            <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                                <h4 class="text-sm font-semibold text-slate-800">
                                    Horários de funcionamento
                                </h4>
                            </div>

                            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-white text-xs uppercase text-slate-500">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Dia</th>
                                            <th class="px-4 py-3 text-left">Situação</th>
                                            <th class="px-4 py-3 text-left">Abertura</th>
                                            <th class="px-4 py-3 text-left">Fechamento</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($weekdays as $day => $label)
                                            @php $hour = $savedHours->get($day); @endphp

                                            <tr>
                                                <td class="px-4 py-2 font-medium text-slate-700">
                                                    {{ $label }}
                                                </td>

                                                <td class="px-4 py-2">
                                                    <select name="hours[{{ $day }}][is_open]"
                                                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                        <option value="1"
                                                            @selected(old("hours.$day.is_open", $hour?->is_open ?? false) == 1)>
                                                            Aberto
                                                        </option>
                                                        <option value="0"
                                                            @selected(old("hours.$day.is_open", $hour?->is_open ?? false) == 0)>
                                                            Fechado
                                                        </option>
                                                    </select>
                                                </td>

                                                <td class="px-4 py-2">
                                                    <input type="time"
                                                        name="hours[{{ $day }}][opens_at]"
                                                        value="{{ old("hours.$day.opens_at", $hour?->opens_at ? substr($hour->opens_at, 0, 5) : '') }}"
                                                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                </td>

                                                <td class="px-4 py-2">
                                                    <input type="time"
                                                        name="hours[{{ $day }}][closes_at]"
                                                        value="{{ old("hours.$day.closes_at", $hour?->closes_at ? substr($hour->closes_at, 0, 5) : '') }}"
                                                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    @endif
                </section>
            @endforeach

        </div>

        {{-- Rodapé fixo dentro do formulário --}}
        <div class="sticky bottom-0 z-10 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-4 py-2">
            <p class="text-xs text-slate-500">
                As configurações são aplicadas somente a esta unidade.
            </p>

            <button type="submit"
                class="rounded-lg bg-emerald-700 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                Salvar Configurações
            </button>
        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('unit-settings-root');
    if (!root) return;

    const form = root.querySelector('#unit-settings-form');
    const tabs = [...root.querySelectorAll('[data-settings-tab]')];
    const panels = [...root.querySelectorAll('[data-settings-panel]')];
    const status = root.querySelector('#settings-status');

    function showTab(index) {
        panels.forEach((panel, i) => {
            panel.classList.toggle('hidden', i !== index);
        });

        tabs.forEach((tab, i) => {
            const active = i === index;

            tab.classList.toggle('bg-white', active);
            tab.classList.toggle('text-emerald-800', active);
            tab.classList.toggle('border', active);
            tab.classList.toggle('border-slate-200', active);
            tab.classList.toggle('border-b-white', active);
            tab.classList.toggle('text-slate-600', !active);
        });
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => showTab(index));
    });

    form.addEventListener('change', function () {
        status.textContent = 'Alterações não salvas';
        status.className =
            'rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700';
    });

    showTab(0);
});
</script>

@endsection
