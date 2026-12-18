@php
    /*
     * Consulta somente os acolhimentos da unidade ativa.
     * Sem contexto, nenhum dado clínico é retornado.
     */
    $assessments = \App\Models\NursingAssessment::query()
        ->with(['professional', 'unit'])
        ->where('patient_id', $patient->id)
        ->where('network_id', $context?->network_id ?? -1)
        ->where('unit_id', $context?->unit_id ?? -1)
        ->orderByDesc('created_at')
        ->get();

    $latest = $assessments->first();

    $latestAllergy = $assessments->first(
        fn ($item) => filled($item->allergies)
    );

    $latestMedication = $assessments->first(
        fn ($item) => filled($item->current_medications)
    );

    $latestHistory = $assessments->first(
        fn ($item) => filled($item->medical_history)
    );

    $latestLifestyle = $assessments->first(
        fn ($item) => filled($item->lifestyle)
    );
@endphp

<div class="w-full min-w-0 space-y-6 overflow-x-hidden p-4 sm:p-6">

    <div>
        <h2 class="text-lg font-semibold text-slate-900">
            Resumo clínico
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Informações registradas nos acolhimentos desta unidade.
        </p>
    </div>

    @if($latest)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-xs font-semibold uppercase text-emerald-700">
                Último acolhimento
            </p>

            <p class="mt-1 text-sm text-emerald-900">
                {{ $latest->created_at->format('d/m/Y H:i') }}
                • {{ $latest->unit?->name }}
                • {{ $latest->professional?->name }}
            </p>
        </div>
    @endif

    <section>
        <h3 class="mb-3 text-sm font-semibold uppercase text-slate-500">
            Alertas
        </h3>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

            <div class="min-w-0 rounded-xl border border-amber-200 bg-amber-50 p-5">
                <h4 class="font-semibold text-amber-900">
                    Alergias
                </h4>

                <p class="mt-2 whitespace-pre-wrap break-words text-sm text-amber-800">
                    {{ $latestAllergy?->allergies ?? 'Nenhuma informação de alergia registrada.' }}
                </p>
            </div>

            <div class="min-w-0 rounded-xl border border-red-200 bg-red-50 p-5">
                <h4 class="font-semibold text-red-900">
                    Alertas clínicos
                </h4>

                <p class="mt-2 text-sm text-red-700">
                    Nenhum alerta clínico específico registrado.
                </p>
            </div>

            <div class="min-w-0 rounded-xl border border-blue-200 bg-blue-50 p-5">
                <h4 class="font-semibold text-blue-900">
                    Problemas ativos
                </h4>

                <p class="mt-2 text-sm text-blue-700">
                    Nenhum problema ativo formalmente registrado.
                </p>
            </div>

        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

        <section class="min-w-0 rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900">
                Última queixa principal
            </h3>

            <p class="mt-3 whitespace-pre-wrap break-words text-sm text-slate-700">
                {{ $latest?->chief_complaint ?? 'Nenhuma queixa registrada.' }}
            </p>
        </section>

        <section class="min-w-0 rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900">
                Medicamentos em uso
            </h3>

            <p class="mt-3 whitespace-pre-wrap break-words text-sm text-slate-700">
                {{ $latestMedication?->current_medications ?? 'Nenhuma informação sobre medicamentos registrada.' }}
            </p>
        </section>

        <section class="min-w-0 rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900">
                Antecedentes de saúde
            </h3>

            <p class="mt-3 whitespace-pre-wrap break-words text-sm text-slate-700">
                {{ $latestHistory?->medical_history ?? 'Nenhum antecedente informado.' }}
            </p>
        </section>

        <section class="min-w-0 rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900">
                Hábitos e condições gerais
            </h3>

            <p class="mt-3 whitespace-pre-wrap break-words text-sm text-slate-700">
                {{ $latestLifestyle?->lifestyle ?? 'Nenhuma informação registrada.' }}
            </p>
        </section>

        <section class="min-w-0 rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900">
                Diagnósticos e condições
            </h3>

            <p class="mt-3 text-sm text-slate-500">
                Nenhum diagnóstico formal registrado.
            </p>
        </section>

        <section class="min-w-0 rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900">
                Últimas evoluções
            </h3>

            <p class="mt-3 text-sm text-slate-500">
                Nenhuma evolução clínica registrada.
            </p>
        </section>

        <section class="min-w-0 rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900">
                Exames recentes
            </h3>

            <p class="mt-3 text-sm text-slate-500">
                Nenhum resultado recente disponível.
            </p>
        </section>

    </div>
</div>
