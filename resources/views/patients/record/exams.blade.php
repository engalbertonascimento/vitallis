@php
    $currentEncounter = $medicalEncounters->firstWhere('status', 'in_progress');

    $requests = \App\Models\MedicalExamRequest::query()
        ->with(['items', 'professional', 'unit'])
        ->where('patient_id', $patient->id)
        ->where('network_id', $context?->network_id ?? -1)
        ->where('unit_id', $context?->unit_id ?? -1)
        ->latest('requested_at')
        ->get();

    $canCreate = $currentEncounter
        && auth()->user()->hasPermission('exams.create')
        && (int) $currentEncounter->professional_user_id === (int) auth()->id();
@endphp

<div id="exams-root" class="w-full min-w-0 space-y-5 p-4">

    <div class="flex items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Solicitação de Exames</h2>
            <p class="text-sm text-slate-500">Exames solicitados nesta unidade.</p>
        </div>

        @if($canCreate)
            <button type="button" id="exam-create"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                Solicitar Exames
            </button>
        @endif
    </div>

    @if($canCreate)
        <section id="exam-editor" class="hidden rounded-xl border border-emerald-200 p-4">
            <form method="POST"
                data-vt-clinic="5" data-vt-retry="{{ $errors->any() ? 1 : 0 }}" action="{{ route('medical-exams.store', $currentEncounter) }}"
                class="space-y-4">
                @csrf
                <p class="text-xs text-slate-600">* Campo obrigatório</p>
                @if($errors->hasAny(['priority','items','items.*','clinical_justification']))
                    <div role="alert" class="vt-safety-note" data-error>Solicitação não registrada. Confira todos os campos, inclusive a prioridade, antes de enviar novamente. {{ $errors->first() }}</div>
                @endif

                <div>
                    <label for="vt-exam-priority" class="text-sm font-semibold">Prioridade *</label>
                    <select id="vt-exam-priority" name="priority" required
                        class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                        <option value="routine">Rotina</option>
                        <option value="urgent">Urgente</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="vt-exam-itemsexam_category" class="text-sm font-semibold">Categoria *</label>
                        <select id="vt-exam-itemsexam_category" name="items[0][exam_category]" required
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            <option value="">Selecione</option>
                            <option value="laboratory">Laboratorial</option>
                            <option value="imaging">Imagem</option>
                            <option value="cardiology">Cardiologia</option>
                            <option value="neurology">Neurologia</option>
                            <option value="other">Outro</option>
                        </select>
                    </div>

                    <div>
                        <label for="vt-exam-itemsexam_name" class="text-sm font-semibold">Exame *</label>
                        <input id="vt-exam-itemsexam_name" name="items[0][exam_name]" required
                            maxlength="255" placeholder="Informe o nome do exame solicitado"
                            class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                    </div>
                </div>

                <div>
                    <label for="vt-exam-itemsinstructions" class="text-sm font-semibold">Orientações específicas</label>
                    <textarea id="vt-exam-itemsinstructions" name="items[0][instructions]" maxlength="10000" rows="2" placeholder="Ex.: Informar preparo ou orientações específicas do exame."
                        class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm"></textarea>
                </div>

                <div>
                    <label for="vt-exam-clinical_justification" class="text-sm font-semibold">Justificativa clínica</label>
                    <textarea id="vt-exam-clinical_justification" name="clinical_justification" maxlength="10000" rows="2" placeholder="Ex.: Investigação de sintomas ou acompanhamento clínico."
                        class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white">
                        Registrar Solicitação
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section id="exam-record-panel" aria-label="Solicitação selecionada">

        @forelse($requests as $examRequest)
            <details class="rounded-lg border border-slate-200">
                <summary class="cursor-pointer p-4 text-sm font-semibold">
                    {{ $examRequest->requested_at->format('d/m/Y H:i') }}
                    • {{ $examRequest->professional?->name }}
                    • {{ $examRequest->unit?->name }}
                    • {{ $examRequest->items->count() }} exame(s)
                </summary>

                <div class="space-y-3 border-t border-slate-200 p-4">

                    <div class="flex justify-end">
                        @if(auth()->user()->hasPermission('exams.print'))
<a href="{{ route('medical-exams.print', $examRequest) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                            Imprimir / Salvar PDF
                        </a>
@endif

                    </div>

                    <p class="text-sm">
                        <strong>Prioridade:</strong>
                        {{ $examRequest->priority === 'urgent' ? 'Urgente' : 'Rotina' }}
                    </p>

                    @foreach($examRequest->items as $item)
                        <div class="rounded-lg bg-slate-50 p-3 text-sm">
                            <strong>{{ $item->exam_name }}</strong>

                            @if($item->instructions)
                                <p class="mt-1 text-slate-600">{{ $item->instructions }}</p>
                            @endif
                        </div>
                    @endforeach

                    @if($examRequest->clinical_justification)
                        <p class="text-sm text-slate-600">
                            <strong>Justificativa:</strong>
                            {{ $examRequest->clinical_justification }}
                        </p>
                    @endif
                </div>
            </details>
        @empty
            <p class="mt-4 text-sm text-slate-500">
                Nenhuma solicitação de exames registrada nesta unidade.
            </p>
        @endforelse
    </section>
</div>

<style>
/* vitallis-exams-history-v1 */
#exams-root #exam-record-panel[hidden],#exams-root #exam-editor[hidden]{display:none!important}
#vr .va-shell #exam-record-panel details > summary{display:none}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('exams-root');
    if (!root) return;
    const button = root.querySelector('#exam-create');
    const editor = root.querySelector('#exam-editor');
    const panel = root.querySelector('#exam-record-panel');
    const rail = root.closest('.va-shell')?.querySelector('.va-rail');
    if (!button || !editor || !panel) return;
    function mode(create) {
        editor.classList.toggle('hidden', !create);
        editor.hidden = !create;
        panel.hidden = create;
        button.textContent = create ? 'Voltar ao histórico' : 'Solicitar Exames';
    }
    mode({{ $errors->hasAny(['priority','items','items.*','clinical_justification']) ? 'true' : 'false' }});
    button.addEventListener('click', () => mode(editor.hidden));
    rail?.addEventListener('click', e => {
        if (e.target.closest('.va-list button')) mode(false);
    });
    rail?.querySelector('input')?.addEventListener('input', () => mode(false));
});
</script>
