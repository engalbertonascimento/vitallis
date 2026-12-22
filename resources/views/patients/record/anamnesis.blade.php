@php
    $currentEncounter = $medicalEncounters
        ->firstWhere('status', 'in_progress');

    $history = $medicalEncounters
        ->filter(fn ($item) =>
            $item->status !== 'in_progress'
            && (
                filled($item->chief_complaint)
                || filled($item->history)
                || filled($item->physical_exam)
                || filled($item->assessment)
                || filled($item->plan)
            )
        );

    $canCreate = $currentEncounter
        && $canEditClinicalRecord
        && $ok('medical_records.update') && $ok('medical_records.anamnesis.update')
        && (
            (int) $currentEncounter->professional_user_id === (int) auth()->id()
            || $canSupervise
        );

    $fields = [
        'chief_complaint' => 'Queixa principal',
        'history' => 'História da doença atual',
        'physical_exam' => 'Exame físico',
        'assessment' => 'Avaliação clínica',
        'plan' => 'Conduta',
    ];
@endphp

<div
    id="vitallis-anamnesis"
    class="w-full min-w-0 max-w-full space-y-5 overflow-x-hidden p-3 sm:p-5"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-lg font-semibold text-slate-900">
                Anamnese
            </h2>

            <p class="text-sm text-slate-500">
                Registros clínicos da unidade atual.
            </p>
        </div>

        @if($canCreate)
            <button
                type="button"
                id="anamnesis-create"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white"
            >
                Criar Anamnese
            </button>
        @endif
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if($canCreate)
        <section
            id="anamnesis-editor"
            class="{{ $errors->any() ? '' : 'hidden' }} w-full min-w-0 rounded-xl border border-emerald-200 bg-white p-3 sm:p-5"
        >
            <div class="mb-4">
                <h3 class="font-semibold text-slate-900">
                    Ficha de Anamnese
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                    Atendimento #{{ $currentEncounter->id }}
                    • {{ $currentEncounter->unit?->name }}
                    • {{ $currentEncounter->professional?->name }}
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('medical-anamnesis.update', $currentEncounter) }}"
                id="anamnesis-form"
                class="w-full min-w-0"
            >
                @csrf
                @method('PUT')

                <div class="mb-4 flex flex-wrap gap-2" id="anamnesis-steps">
                    @foreach($fields as $field => $label)
                        <button
                            type="button"
                            data-step-button="{{ $loop->index }}"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600"
                        >
                            {{ $loop->iteration }}. {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="min-w-0 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:p-4">
                    @foreach($fields as $field => $label)
                        <div
                            data-anamnesis-step="{{ $loop->index }}"
                            class="{{ $loop->first ? '' : 'hidden' }} min-w-0"
                        >
                            <label
                                for="anamnesis-{{ $field }}"
                                class="mb-2 block text-sm font-semibold text-slate-800"
                            >
                                {{ $label }}
                            </label>

                            <textarea
                                id="anamnesis-{{ $field }}"
                                name="{{ $field }}"
                                rows="5"
                                maxlength="{{ $field === 'chief_complaint' ? 10000 : 30000 }}"
                                class="block w-full min-w-0 max-w-full resize-y rounded-lg border border-slate-300 bg-white p-3 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >{{ old($field, $currentEncounter->{$field}) }}</textarea>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <span
                        id="anamnesis-progress"
                        class="text-xs font-medium text-slate-500"
                        aria-live="polite"
                    >
                        Etapa 1 de {{ count($fields) }}
                    </span>

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            id="anamnesis-prev"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700"
                        >
                            Anterior
                        </button>

                        <button
                            type="button"
                            id="anamnesis-next"
                            class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white"
                        >
                            Próximo
                        </button>

                        <button
                            type="submit"
                            class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white"
                        >
                            Salvar Anamnese
                        </button>
                    </div>
                </div>
            </form>
        </section>
    @elseif(! $currentEncounter)
        <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
            Inicie um atendimento pela Agenda para criar uma anamnese.
        </div>
    @else
        <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800">
            Seu usuário não possui autorização para registrar esta anamnese.
        </div>
    @endif

    <section class="border-t border-slate-200 pt-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-semibold text-slate-900">
                Histórico de Anamneses
            </h3>

            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-600">
                {{ $history->count() }} registros
            </span>
        </div>

        @forelse($history as $encounter)
            <details class="mt-3 min-w-0 overflow-hidden rounded-lg border border-slate-200">
                <summary class="cursor-pointer p-4 text-sm font-semibold text-slate-800">
                    {{ $encounter->started_at?->format('d/m/Y H:i') }}
                    • {{ $encounter->unit?->name }}
                    • {{ $encounter->professional?->name }}
                </summary>

                <div class="space-y-4 border-t border-slate-200 p-4">
                    @foreach($fields as $field => $label)
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold uppercase text-slate-500">
                                {{ $label }}
                            </h4>

                            <p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-700">
                                {{ $encounter->{$field} ?: 'Não informado.' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </details>
        @empty
            <p class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-500">
                Nenhuma anamnese anterior registrada nesta unidade.
            </p>
        @endforelse
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('vitallis-anamnesis');
    if (!root) return;

    const editor = root.querySelector('#anamnesis-editor');
    const create = root.querySelector('#anamnesis-create');

    if (!editor || !create) return;

    const steps = Array.from(
        root.querySelectorAll('[data-anamnesis-step]')
    );

    const buttons = Array.from(
        root.querySelectorAll('[data-step-button]')
    );

    const prev = root.querySelector('#anamnesis-prev');
    const next = root.querySelector('#anamnesis-next');
    const progress = root.querySelector('#anamnesis-progress');

    let current = 0;

    function showStep(index) {
        current = Math.max(0, Math.min(index, steps.length - 1));

        steps.forEach((step, i) => {
            step.classList.toggle('hidden', i !== current);
        });

        buttons.forEach((button, i) => {
            button.classList.toggle('bg-emerald-700', i === current);
            button.classList.toggle('text-white', i === current);
            button.classList.toggle('border-emerald-700', i === current);
        });

        prev.disabled = current === 0;
        next.disabled = current === steps.length - 1;

        prev.classList.toggle('opacity-40', prev.disabled);
        next.classList.toggle('opacity-40', next.disabled);

        progress.textContent =
            `Etapa ${current + 1} de ${steps.length}`;
    }

    create.addEventListener('click', function () {
        editor.classList.remove('hidden');
        showStep(0);
        editor.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    prev.addEventListener('click', function () {
        showStep(current - 1);
    });

    next.addEventListener('click', function () {
        showStep(current + 1);
    });

    buttons.forEach((button, index) => {
        button.addEventListener('click', function () {
            showStep(index);
        });
    });

    showStep(0);
});
</script>
