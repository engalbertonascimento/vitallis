@extends('layouts.app')

@section('title', $patient->name . ' | Vitallis')
@section('header', 'Paciente')
@section('subtitle', 'Prontuário e informações clínicas')

@section('content')

@php
    $requestedTab = request('tab', 'summary');

    $availableTabs = [
        'summary' => [
            'label' => 'Resumo',
            'visible' => true,
        ],

        'nursing' => [
            'label' => 'Acolhimento',
            'visible' => $tabs['nursing'] ?? false,
        ],

        'evolutions' => [
            'label' => 'Evoluções',
            'visible' => $tabs['evolutions'] ?? false,
        ],

        'prescriptions' => [
            'label' => 'Prescrições',
            'visible' => $tabs['prescriptions'] ?? false,
        ],

        'exams' => [
            'label' => 'Exames',
            'visible' => $tabs['exams'] ?? false,
        ],

        'scales' => [
            'label' => 'Escalas',
            'visible' => $tabs['scales'] ?? false,
        ],

        'diagnoses' => [
            'label' => 'Diagnósticos',
            'visible' => $tabs['diagnoses'] ?? false,
        ],

        'documents' => [
            'label' => 'Documentos',
            'visible' => $tabs['documents'] ?? false,
        ],

        'registration' => [
            'label' => 'Fichas',
            'visible' => true,
        ],

        'discharge' => [
            'label' => 'Alta',
            'visible' => $tabs['discharge'] ?? false,
        ],
    ];

    $visibleTabs = collect($availableTabs)
        ->filter(
            fn ($tab) => $tab['visible']
        );

    $activeTab = $visibleTabs->has($requestedTab)
        ? $requestedTab
        : 'summary';

    $displayName = $patient->social_name
        ?: $patient->name;

    $activeTabView = match ($activeTab) {
        'registration' =>
            'patients.record.registration',

        'encounters' =>
            'patients.record.encounters',

        'nursing' =>
            'patients.record.nursing',

        'evolutions' =>
            'patients.record.evolutions',

        'diagnoses' =>
            'patients.record.diagnoses',

        'prescriptions' =>
            'patients.record.prescriptions',

        'exams' =>
            'patients.record.exams',

        'scales' =>
            'patients.record.scales',

        'documents' =>
            'patients.record.documents',

        'discharge' =>
            'patients.record.discharge',

        default =>
            'patients.record.summary',
    };
@endphp


<div class="space-y-6">

    {{-- =========================================================
         CABEÇALHO HORIZONTAL DO PACIENTE
    ========================================================== --}}
    @php
        $patientAge = $patient->birth_date
            ? $patient->birth_date->age
            : null;

        $activeProfessional = $activeAppointment?->professional?->name;

        $activeRoom = $activeAppointment
            ?->schedule
            ?->serviceLocation
            ?->name;
    @endphp

    <section class="w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex w-full items-center gap-6 overflow-x-auto whitespace-nowrap px-5 py-4">

            {{-- Nome --}}
            <span class="shrink-0 text-base font-bold text-slate-900">
                {{ $displayName }}
            </span>

            {{-- Status --}}
            @if(! $patient->active)
                <span class="shrink-0 rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                    Inativo
                </span>
            @elseif($activeAppointment)
                <span class="shrink-0 rounded-full bg-violet-100 px-3 py-1 text-xs font-semibold text-violet-700">
                    Em atendimento
                </span>
            @else
                <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                    Ativo
                </span>
            @endif

            {{-- Informações --}}
            @foreach([
                'ID' => '#' . $patient->id,
                'Idade' => $patientAge !== null ? $patientAge . ' anos' : 'N/I',
                'CPF' => $patient->cpf ?: 'N/I',
                'CNS' => $patient->cns ?: 'N/I',
                'Sexo' => $patient->sex ?: 'N/I',
                'Profissional' => $activeProfessional ?: 'Sem atendimento',
                'Consultório' => $activeRoom ?: 'N/I',
            ] as $label => $value)

                <div class="flex shrink-0 items-center gap-1.5 border-l border-slate-200 pl-5 text-xs">

                    <span class="font-semibold text-slate-500">
                        {{ $label }}:
                    </span>

                    <span class="font-medium text-slate-900">
                        {{ $value }}
                    </span>

                </div>

            @endforeach

            {{-- Modo --}}
            <div class="ml-auto shrink-0 border-l border-slate-200 pl-5">

                @if($canEditClinicalRecord)
                    <span title="Edição clínica permitida"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        ✎
                    </span>
                @else
                    <span title="Modo visualização"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        👁
                    </span>
                @endif

            </div>

        </div>

    </section>


    {{-- =========================================================
         FICHÁRIO
    ========================================================== --}}
    <section>

        {{-- Orelhas --}}
        <div class="flex gap-1 overflow-x-auto px-2 pt-2">

            @foreach($visibleTabs as $tabKey => $tab)

                <a
                    href="{{ route('patients.show', [
                        'patient' => $patient->id,
                        'tab' => $tabKey,
                    ]) }}"
                    class="
                        relative whitespace-nowrap rounded-t-xl border px-4 py-3 text-sm font-semibold transition

                        {{
                            $activeTab === $tabKey
                                ? 'z-10 -mb-px border-slate-300 border-b-white bg-white text-emerald-800 shadow-sm'
                                : 'border-slate-200 bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800'
                        }}
                    "
                >
                    {{ $tab['label'] }}

                    @if(
                        $tabKey === 'encounters'
                        && $activeAppointment
                    )

                        <span class="ml-1 inline-block h-2 w-2 rounded-full bg-violet-600"></span>

                    @endif

                </a>

            @endforeach

        </div>


        {{-- Folha selecionada --}}
        <div class="min-h-[520px] rounded-b-2xl rounded-tr-2xl border border-slate-300 bg-white shadow-sm">

            @include($activeTabView, [
                'tabLabel' =>
                    $availableTabs[$activeTab]['label'],

                'patient' =>
                    $patient,

                'activeAppointment' =>
                    $activeAppointment,

                'isResponsibleProfessional' =>
                    $isResponsibleProfessional,

                'canEditClinicalRecord' =>
                    $canEditClinicalRecord,

                'recordMode' =>
                    $recordMode,
            ])

        </div>

    </section>

</div>

@endsection