@php
    $currentEncounter = $medicalEncounters
        ->firstWhere('status', 'in_progress');

    $evolutions = \App\Models\ClinicalEvolution::query()
        ->with(['professional', 'unit'])
        ->where('patient_id', $patient->id)
        ->where('network_id', $context?->network_id ?? -1)
        ->where('unit_id', $context?->unit_id ?? -1)
        ->orderByDesc('recorded_at')
        ->get();

    $medicalAllowed = $ok('medical_records.evolutions.medical');
    $nursingAllowed = $ok('medical_records.evolutions.nursing');
    $canCreate = $currentEncounter && ($medicalAllowed || $nursingAllowed)
        && auth()->user()->hasPermission('medical_records.create')
        && (int) $currentEncounter->professional_user_id === (int) auth()->id();
@endphp

<div id="evolutions-root" class="w-full min-w-0 space-y-5 overflow-x-hidden p-3 sm:p-5">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                Evoluções Clínicas
            </h2>

            <p class="text-sm text-slate-500">
                Registros cronológicos dos atendimentos nesta unidade.
            </p>
        </div>

        @if($canCreate)
            <button type="button" id="evolution-create"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                Nova Evolução
            </button>
        @endif
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if($canCreate)
        <section id="evolution-editor"
            class="{{ $errors->any() ? '' : 'hidden' }} rounded-xl border border-emerald-200 bg-white p-4">

            <form method="POST"
                action="{{ route('clinical-evolutions.store', $currentEncounter) }}"
                id="structured-evolution-form"
                class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                    <div>
                        <label class="block text-sm font-semibold text-slate-700">
                            Tipo de evolução
                        </label>
                        <select name="evolution_type" required
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            @if($medicalAllowed)<option value="medical">Médica</option>@endif
                            @if($nursingAllowed)<option value="nursing">Enfermagem</option>@endif
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700">
                            Situação atual
                        </label>
                        <select id="ev-situation"
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            <option value="">Não informado</option>
                            <option>Sem queixas no momento</option>
                            <option>Queixa persistente</option>
                            <option>Melhora dos sintomas</option>
                            <option>Piora dos sintomas</option>
                            <option>Nova queixa</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700">
                            Estado geral
                        </label>
                        <select id="ev-general"
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            <option value="">Não avaliado</option>
                            <option>Bom estado geral</option>
                            <option>Regular estado geral</option>
                            <option>Mau estado geral</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700">
                            Nível de consciência
                        </label>
                        <select id="ev-consciousness"
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            <option value="">Não avaliado</option>
                            <option>Alerta e orientado</option>
                            <option>Sonolento</option>
                            <option>Confuso</option>
                            <option>Rebaixamento do nível de consciência</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700">
                            Escala de dor
                        </label>
                        <select id="ev-pain"
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            <option value="">Não avaliada</option>
                            @for($i = 0; $i <= 10; $i++)
                                <option value="{{ $i }}">{{ $i }}</option>
                            @endfor
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700">
                            Avaliação
                        </label>
                        <select id="ev-assessment"
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            <option value="">Não informada</option>
                            <option>Quadro estável</option>
                            <option>Evolução favorável</option>
                            <option>Sem alteração significativa</option>
                            <option>Necessita reavaliação</option>
                            <option>Agravamento clínico</option>
                        </select>
                    </div>
                </div>

                <fieldset class="rounded-lg border border-slate-200 p-4">
                    <legend class="px-2 text-sm font-semibold text-slate-700">
                        Sintomas associados
                    </legend>

                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                        @foreach([
                            'Cefaleia', 'Febre', 'Náuseas', 'Vômitos',
                            'Tontura', 'Dispneia', 'Tosse', 'Dor abdominal',
                            'Fadiga', 'Diarreia', 'Dor torácica', 'Outros sintomas'
                        ] as $symptom)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" class="ev-symptom rounded border-slate-300"
                                    value="{{ $symptom }}">
                                {{ $symptom }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="rounded-lg border border-slate-200 p-4">
                    <legend class="px-2 text-sm font-semibold text-slate-700">
                        Conduta realizada
                    </legend>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach([
                            'Orientações ao paciente',
                            'Manter acompanhamento',
                            'Reavaliação clínica',
                            'Monitorização de sinais vitais',
                            'Solicitação de exames',
                            'Prescrição registrada separadamente',
                            'Encaminhamento para especialista',
                            'Encaminhamento para urgência',
                        ] as $conduct)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" class="ev-conduct rounded border-slate-300"
                                    value="{{ $conduct }}">
                                {{ $conduct }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <label for="ev-notes" class="block text-sm font-semibold text-slate-700">
                        Observações adicionais (opcional)
                    </label>
                    <textarea id="ev-notes" rows="2"
                        class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm"
                        placeholder="Registre informações que não estejam nas opções acima."></textarea>
                </div>

                <input type="hidden" name="subjective" id="ev-subjective-output">
                <input type="hidden" name="objective" id="ev-objective-output">
                <input type="hidden" name="assessment" id="ev-assessment-output">
                <input type="hidden" name="plan" id="ev-plan-output">

                <div class="flex justify-end">
                    <button type="submit"
                        class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white">
                        Registrar Evolução
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="border-t border-slate-200 pt-5">
        <h3 class="font-semibold text-slate-900">
            Histórico de Evoluções
        </h3>

        @forelse($evolutions as $evolution)
            <details class="mt-3 overflow-hidden rounded-lg border border-slate-200">
                <summary class="cursor-pointer p-4 text-sm font-semibold">
                    {{ $evolution->recorded_at->format('d/m/Y H:i') }}
                    • {{ $evolution->professional?->name }}
                    • {{ $evolution->unit?->name }}
                    • {{ $evolution->evolution_type === 'medical' ? 'Médica' : 'Enfermagem' }}
                </summary>

                <div class="space-y-3 border-t border-slate-200 p-4">
                    @foreach([
                        'subjective' => 'Subjetivo',
                        'objective' => 'Objetivo',
                        'assessment' => 'Avaliação',
                        'plan' => 'Plano',
                    ] as $field => $label)
                        <div>
                            <h4 class="text-xs font-bold uppercase text-slate-500">
                                {{ $label }}
                            </h4>

                            <p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-700">
                                {{ $evolution->{$field} ?: 'Não informado.' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </details>
        @empty
            <p class="mt-4 text-sm text-slate-500">
                Nenhuma evolução clínica registrada nesta unidade.
            </p>
        @endforelse
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('evolutions-root');
    if (!root) return;

    const create = root.querySelector('#evolution-create');
    const editor = root.querySelector('#evolution-editor');

    if (!create || !editor) return;

    create.addEventListener('click', function () {
        editor.classList.toggle('hidden');
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('structured-evolution-form');
    if (!form) return;

    const value = id => document.getElementById(id)?.value.trim() || '';

    const selected = selector =>
        [...form.querySelectorAll(selector + ':checked')]
            .map(element => element.value);

    form.addEventListener('submit', function (event) {
        const subjective = [
            value('ev-situation'),
            selected('.ev-symptom').length
                ? 'Sintomas: ' + selected('.ev-symptom').join(', ')
                : ''
        ].filter(Boolean).join('. ');

        const objective = [
            value('ev-general'),
            value('ev-consciousness'),
            value('ev-pain') !== ''
                ? 'Dor: ' + value('ev-pain') + '/10'
                : ''
        ].filter(Boolean).join('. ');

        const assessment = value('ev-assessment');

        const plan = [
            selected('.ev-conduct').length
                ? selected('.ev-conduct').join('; ')
                : '',
            value('ev-notes')
        ].filter(Boolean).join('. ');

        document.getElementById('ev-subjective-output').value = subjective;
        document.getElementById('ev-objective-output').value = objective;
        document.getElementById('ev-assessment-output').value = assessment;
        document.getElementById('ev-plan-output').value = plan;

        if (![subjective, objective, assessment, plan].some(Boolean)) {
            event.preventDefault();
            alert('Selecione pelo menos uma informação clínica.');
        }
    });
});
</script>
