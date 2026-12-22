@php
    $assessments = \App\Models\NursingAssessment::query()
        ->with(['professional', 'unit'])
        ->where('patient_id', $patient->id)
        ->where('network_id', $context?->network_id ?? -1)
        ->where('unit_id', $context?->unit_id ?? -1)
        ->orderByDesc('created_at')
        ->get();

    $canCreateNursing = $context && $canAllergies && $ok('medical_records.nursing.create')
        && auth()->user()->hasPermission('medical_records.create');
@endphp

<div id="nursing-root" class="w-full min-w-0 space-y-5 overflow-x-hidden p-3 sm:p-5">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                Acolhimento de Enfermagem
            </h2>
            <p class="text-sm text-slate-500">
                Avaliação inicial e histórico da unidade.
            </p>
        </div>

        @if($canCreateNursing)
            <button type="button" id="nursing-create"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                Novo Acolhimento
            </button>
        @endif
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if($canCreateNursing)
        <section id="nursing-editor"
            class="{{ $errors->any() ? '' : 'hidden' }} rounded-xl border border-emerald-200 bg-white p-4">

            <form method="POST"
                action="{{ route('nursing.store', $patient) }}"
                id="nursing-form">
                @csrf

                @php
                    $steps = [
                        'Motivo e sintomas' => [
                            'chief_complaint' => ['Queixa principal', 'textarea'],
                            'symptom_duration' => ['Tempo de evolução', 'text'],
                        ],
                        'Histórico de saúde' => [
                            'medical_history' => ['Antecedentes pessoais e familiares', 'textarea'],
                            'allergies' => ['Alergias e reações', 'textarea'],
                            'current_medications' => ['Medicamentos em uso', 'textarea'],
                        ],
                        'Hábitos' => [
                            'lifestyle' => ['Hábitos e condições gerais', 'textarea'],
                        ],
                        'Sinais vitais' => [
                            'blood_pressure' => ['Pressão arterial (mmHg)', 'text'],
                            'heart_rate' => ['Frequência cardíaca (bpm)', 'number'],
                            'respiratory_rate' => ['Frequência respiratória (irpm)', 'number'],
                            'temperature' => ['Temperatura (°C)', 'number'],
                            'oxygen_saturation' => ['Saturação (%)', 'number'],
                            'weight' => ['Peso (kg)', 'number'],
                            'height' => ['Altura (cm)', 'number'],
                            'blood_glucose' => ['Glicemia (mg/dL)', 'number'],
                            'pain_scale' => ['Dor (0 a 10)', 'number'],
                        ],
                        'Observações e encaminhamento' => [
                            'nursing_notes' => ['Observações de enfermagem', 'textarea'],
                            'referral' => ['Encaminhamento', 'textarea'],
                        ],
                    ];
                @endphp

                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach(array_keys($steps) as $stepName)
                        <button type="button"
                            data-nursing-button="{{ $loop->index }}"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium">
                            {{ $loop->iteration }}. {{ $stepName }}
                        </button>
                    @endforeach
                </div>

                @foreach($steps as $stepName => $fields)
                    <div data-nursing-step="{{ $loop->index }}"
                        class="{{ $loop->first ? '' : 'hidden' }} grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2">

                        @foreach($fields as $field => [$label, $type])
                            <div class="{{ $type === 'textarea' ? 'md:col-span-2' : '' }} min-w-0">
                                <label for="nursing-{{ $field }}"
                                    class="mb-1 block text-sm font-semibold text-slate-700">
                                    {{ $label }}
                                </label>

                                @if($type === 'textarea')
                                    <textarea id="nursing-{{ $field }}"
                                        name="{{ $field }}" rows="3"
                                        class="w-full min-w-0 rounded-lg border border-slate-300 p-3 text-sm">{{ old($field) }}</textarea>
                                @else
                                    <input id="nursing-{{ $field }}"
                                        name="{{ $field }}"
                                        type="{{ $type }}"
                                        value="{{ old($field) }}"
                                        @if($type === 'number') step="any" @endif
                                        class="w-full min-w-0 rounded-lg border border-slate-300 p-3 text-sm">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                    <span id="nursing-progress" class="text-xs text-slate-500"></span>

                    <div class="flex gap-2">
                        <button type="button" id="nursing-prev"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm">
                            Anterior
                        </button>

                        <button type="button" id="nursing-next"
                            class="rounded-lg bg-slate-700 px-4 py-2 text-sm text-white">
                            Próximo
                        </button>

                        <button type="submit"
                            class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                            Salvar Acolhimento
                        </button>
                    </div>
                </div>
            </form>
        </section>
    @endif

    <section class="border-t border-slate-200 pt-5">
        <h3 class="font-semibold text-slate-900">
            Histórico de Acolhimentos
        </h3>

        @forelse($assessments as $assessment)
            <details class="mt-3 rounded-lg border border-slate-200">
                <summary class="cursor-pointer p-4 text-sm font-semibold">
                    {{ $assessment->created_at->format('d/m/Y H:i') }}
                    • {{ $assessment->professional?->name }}
                    • {{ $assessment->unit?->name }}
                </summary>

                <div class="space-y-3 border-t border-slate-200 p-4 text-sm">
                    @foreach([
                        'chief_complaint' => 'Queixa principal',
                        'symptom_duration' => 'Tempo de evolução',
                        'medical_history' => 'Histórico de saúde',
                        'allergies' => 'Alergias',
                        'current_medications' => 'Medicamentos',
                        'lifestyle' => 'Hábitos',
                        'blood_pressure' => 'Pressão arterial',
                        'heart_rate' => 'Frequência cardíaca',
                        'respiratory_rate' => 'Frequência respiratória',
                        'temperature' => 'Temperatura',
                        'oxygen_saturation' => 'Saturação',
                        'weight' => 'Peso',
                        'height' => 'Altura',
                        'blood_glucose' => 'Glicemia',
                        'pain_scale' => 'Dor',
                        'nursing_notes' => 'Observações',
                        'referral' => 'Encaminhamento',
                    ] as $field => $label)
                        @continue($field==='allergies' && !$canAllergies)
                        <div>
                            <strong>{{ $label }}:</strong>
                            <span class="whitespace-pre-wrap break-words">
                                {{ $assessment->{$field} ?? 'Não informado' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </details>
        @empty
            <p class="mt-4 text-sm text-slate-500">
                Nenhum acolhimento registrado nesta unidade.
            </p>
        @endforelse
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('nursing-root');
    if (!root) return;

    const editor = root.querySelector('#nursing-editor');
    const create = root.querySelector('#nursing-create');
    if (!editor || !create) return;

    const steps = [...root.querySelectorAll('[data-nursing-step]')];
    const buttons = [...root.querySelectorAll('[data-nursing-button]')];
    const prev = root.querySelector('#nursing-prev');
    const next = root.querySelector('#nursing-next');
    const progress = root.querySelector('#nursing-progress');

    let current = 0;

    function show(index) {
        current = Math.max(0, Math.min(index, steps.length - 1));

        steps.forEach((step, i) =>
            step.classList.toggle('hidden', i !== current)
        );

        buttons.forEach((button, i) => {
            button.classList.toggle('bg-emerald-700', i === current);
            button.classList.toggle('text-white', i === current);
        });

        prev.disabled = current === 0;
        next.disabled = current === steps.length - 1;

        progress.textContent = `Etapa ${current + 1} de ${steps.length}`;
    }

    create.addEventListener('click', () => {
        editor.classList.remove('hidden');
        show(0);
    });

    prev.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => show(current + 1));

    buttons.forEach((button, index) =>
        button.addEventListener('click', () => show(index))
    );

    show(0);
});
</script>
