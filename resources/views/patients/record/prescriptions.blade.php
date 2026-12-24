@php
    $currentEncounter = $medicalEncounters
        ->firstWhere('status', 'in_progress');

    $prescriptions = \App\Models\MedicalPrescription::query()
        ->with(['items', 'professional', 'unit'])
        ->where('patient_id', $patient->id)
        ->where('network_id', $context?->network_id ?? -1)
        ->where('unit_id', $context?->unit_id ?? -1)
        ->orderByDesc('prescribed_at')
        ->get();

    $canCreate = $currentEncounter
        && auth()->user()->hasPermission('prescriptions.create')
        && (int) $currentEncounter->professional_user_id === (int) auth()->id();
    $pharmacyOptions=$canCreate && \Illuminate\Support\Facades\Schema::hasTable('pharmacy_warehouse_links')
        ? \App\Services\PharmacyOperations::prescriptionOptions((int)$currentEncounter->network_id,(int)$currentEncounter->unit_id) : collect();
@endphp

<div id="prescriptions-root" class="w-full min-w-0 space-y-5 overflow-x-hidden p-3 sm:p-5">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                Prescrições Médicas
            </h2>

            <p class="text-sm text-slate-500">
                Medicamentos prescritos nos atendimentos desta unidade.
            </p>
        </div>

        @if($canCreate)
            <button type="button" id="prescription-create"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                Nova Prescrição
            </button>
        @endif
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if($canCreate)
        <section id="prescription-editor"
            class="{{ $errors->any() ? '' : 'hidden' }} rounded-xl border border-emerald-200 bg-white p-4">

            <form method="POST"
                action="{{ route('medical-prescriptions.store', $currentEncounter) }}"
                id="prescription-form"
                class="space-y-4">
                @csrf

                <div id="prescription-items" class="space-y-4">
                    <div class="prescription-item rounded-lg border border-slate-200 p-4">

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">

                            @if($pharmacyOptions->isNotEmpty())
                            <div class="xl:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600">Medicamento do catálogo (dispensação)</label>
                                <select name="items[0][pharmacy_medication_id]" data-pharmacy-rx class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm">
                                    <option value="">Prescrição externa / texto livre</option>
                                    @foreach($pharmacyOptions as $m)
                                        <option value="{{ $m->id }}" data-name="{{ $m->name }}" data-unit="{{ $m->measure_code?:$m->measure_name }}">{{ $m->name }} · {{ $m->presentation }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600">Quantidade total autorizada <span data-rx-unit></span></label>
                                <input name="items[0][authorized_quantity]" data-rx-qty type="number" min="0.001" step="0.001" disabled placeholder="Informe o total a dispensar" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm">
                            </div>
                            @endif
                            <div class="xl:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600">
                                    Medicamento
                                </label>
                                <input name="items[0][medication_name]" required
                                    placeholder="Nome do medicamento"
                                    class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600">
                                    Apresentação
                                </label>
                                <select data-field="presentation-type"
                                    class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                                    <option value="">Selecione</option>
                                    <option>Comprimido</option>
                                    <option>Cápsula</option>
                                    <option>Solução oral</option>
                                    <option>Suspensão oral</option>
                                    <option>Gotas</option>
                                    <option>Xarope</option>
                                    <option>Injetável</option>
                                    <option>Creme</option>
                                    <option>Pomada</option>
                                    <option>Gel</option>
                                    <option>Spray</option>
                                    <option>Supositório</option>
                                    <option>Adesivo transdérmico</option>
                                    <option>Outra</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600">
                                    Concentração
                                </label>
                                <div class="mt-1 flex gap-2">
                                    <input data-field="concentration-value"
                                        type="text" inputmode="decimal"
                                        placeholder="Ex.: 500"
                                        class="w-1/2 min-w-0 rounded-lg border border-slate-300 p-3 text-sm">

                                    <select data-field="concentration-unit"
                                        class="w-1/2 min-w-0 rounded-lg border border-slate-300 p-3 text-sm">
                                        <option value="">Unidade</option>
                                        <option>mg</option>
                                        <option>g</option>
                                        <option>mcg</option>
                                        <option>mg/mL</option>
                                        <option>mcg/mL</option>
                                        <option>mg/5 mL</option>
                                        <option>UI</option>
                                        <option>UI/mL</option>
                                        <option>%</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600">
                                    Dose por administração
                                </label>
                                <div class="mt-1 flex gap-2">
                                    <input data-field="dose-value"
                                        type="text" inputmode="decimal"
                                        required placeholder="Quantidade"
                                        class="w-1/2 min-w-0 rounded-lg border border-slate-300 p-3 text-sm">

                                    <select data-field="dose-unit" required
                                        class="w-1/2 min-w-0 rounded-lg border border-slate-300 p-3 text-sm">
                                        <option value="">Unidade</option>
                                        <option>comprimido(s)</option>
                                        <option>cápsula(s)</option>
                                        <option>mL</option>
                                        <option>gota(s)</option>
                                        <option>mg</option>
                                        <option>mcg</option>
                                        <option>UI</option>
                                        <option>aplicação(ões)</option>
                                        <option>jato(s)</option>
                                        <option>adesivo(s)</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600">
                                    Via de administração
                                </label>
                                <select name="items[0][route]" required
                                    class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                                    <option value="">Selecione</option>
                                    <option value="oral">Oral</option>
                                    <option value="intravenous">Intravenosa</option>
                                    <option value="intramuscular">Intramuscular</option>
                                    <option value="subcutaneous">Subcutânea</option>
                                    <option value="topical">Tópica</option>
                                    <option value="inhalation">Inalatória</option>
                                    <option value="other">Outra</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600">
                                    Frequência
                                </label>
                                <select data-field="frequency-select" required
                                    class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm">
                                    <option value="">Selecione</option>
                                    <option>1 vez ao dia</option>
                                    <option>A cada 4 horas</option>
                                    <option>A cada 6 horas</option>
                                    <option>A cada 8 horas</option>
                                    <option>A cada 12 horas</option>
                                    <option>A cada 24 horas</option>
                                    <option>2 vezes ao dia</option>
                                    <option>3 vezes ao dia</option>
                                    <option>Antes das refeições</option>
                                    <option>Após as refeições</option>
                                    <option>Ao deitar</option>
                                    <option>Se necessário, conforme orientação</option>
                                    <option>Dose única</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600">
                                    Duração
                                </label>
                                <div class="mt-1 flex gap-2">
                                    <input data-field="duration-value"
                                        type="number" min="1" step="1"
                                        placeholder="Quantidade"
                                        class="w-1/2 min-w-0 rounded-lg border border-slate-300 p-3 text-sm">

                                    <select data-field="duration-unit"
                                        class="w-1/2 min-w-0 rounded-lg border border-slate-300 p-3 text-sm">
                                        <option value="">Período</option>
                                        <option>dia(s)</option>
                                        <option>semana(s)</option>
                                        <option>mês(es)</option>
                                        <option>dose única</option>
                                        <option>uso contínuo</option>
                                    </select>
                                </div>
                            </div>

                        </div>

                        <textarea name="items[0][instructions]" rows="2"
                            placeholder="Orientações específicas (opcional)"
                            class="mt-4 w-full rounded-lg border border-slate-300 p-3 text-sm"></textarea>

                        <input type="hidden" name="items[0][presentation]" data-output="presentation">
                        <input type="hidden" name="items[0][dose]" data-output="dose">
                        <input type="hidden" name="items[0][frequency]" data-output="frequency">
                        <input type="hidden" name="items[0][duration]" data-output="duration">

                    </div>
                </div>

                <button type="button" id="prescription-add-item"
                    class="rounded-lg border border-emerald-300 px-4 py-2 text-sm font-semibold text-emerald-700">
                    + Adicionar medicamento
                </button>

                <div>
                    <label class="block text-sm font-semibold text-slate-700">
                        Orientações gerais
                    </label>

                    <textarea name="general_instructions" rows="2"
                        class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white">
                        Registrar Prescrição
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="border-t border-slate-200 pt-5">
        <h3 class="font-semibold text-slate-900">
            Histórico de Prescrições
        </h3>

        @forelse($prescriptions as $prescription)
            <details class="mt-3 overflow-hidden rounded-lg border border-slate-200">
                <summary class="cursor-pointer p-4 text-sm font-semibold">
                    {{ $prescription->prescribed_at->format('d/m/Y H:i') }}
                    • {{ $prescription->professional?->name }}
                    • {{ $prescription->unit?->name }}
                    • {{ $prescription->items->count() }} medicamento(s)
                </summary>

                <div class="space-y-4 border-t border-slate-200 p-4">

                    <div class="flex justify-end">
                        @if(auth()->user()->hasPermission('prescriptions.print'))
<a href="{{ route('medical-prescriptions.print', $prescription) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">
                            Imprimir Receita
                        </a>
@endif

                    </div>

                    @foreach($prescription->items as $item)
                        <div class="rounded-lg bg-slate-50 p-4 text-sm">
                            <p class="font-semibold text-slate-900">
                                {{ $item->medication_name }}
                                {{ $item->presentation }}
                            </p>

                            <p class="mt-2 text-slate-600">
                                Dose: {{ $item->dose }}
                                • Via: {{ $item->route }}
                                @if($item->pharmacy_medication_id && $item->authorized_quantity)
                                • Total autorizado: {{ $item->authorized_quantity }} {{ $item->authorized_unit }}
                                @endif
                                • Frequência: {{ $item->frequency }}
                                • Duração: {{ $item->duration ?: 'Não informada' }}
                            </p>

                            @if($item->instructions)
                                <p class="mt-2 text-slate-600">
                                    {{ $item->instructions }}
                                </p>
                            @endif
                        </div>
                    @endforeach

                    @if($prescription->general_instructions)
                        <p class="text-sm text-slate-600">
                            <strong>Orientações gerais:</strong>
                            {{ $prescription->general_instructions }}
                        </p>
                    @endif
                </div>
            </details>
        @empty
            <p class="mt-4 text-sm text-slate-500">
                Nenhuma prescrição registrada nesta unidade.
            </p>
        @endforelse
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('prescriptions-root');
    if (!root) return;

    const create = root.querySelector('#prescription-create');
    const editor = root.querySelector('#prescription-editor');
    const add = root.querySelector('#prescription-add-item');
    const container = root.querySelector('#prescription-items');
    const form = root.querySelector('#prescription-form');

    if (!create || !editor || !add || !container || !form) return;

    create.addEventListener('click', () => {
        editor.classList.toggle('hidden');
    });

    container.addEventListener('change',e=>{
        if(!e.target.matches('[data-pharmacy-rx]'))return;
        const row=e.target.closest('.prescription-item'),opt=e.target.selectedOptions[0],qty=row.querySelector('[data-rx-qty]'),name=row.querySelector('input[name$="[medication_name]"]');
        if(e.target.value){name.value=opt.dataset.name;name.readOnly=true;qty.disabled=false;qty.required=true;row.querySelector('[data-rx-unit]').textContent='('+opt.dataset.unit+')';}
        else{name.readOnly=false;name.value='';qty.value='';qty.disabled=true;qty.required=false;row.querySelector('[data-rx-unit]').textContent='';}
    });
    let index = 1;

    add.addEventListener('click', () => {
        if (index >= 30) return;

        const original = container.querySelector('.prescription-item');
        const clone = original.cloneNode(true);

        clone.querySelectorAll('input, select, textarea').forEach(field => {
            if (field.name) {
                field.name = field.name.replace(/items\\[\\d+\\]/, `items[${index}]`);
            }

            field.value = '';
        });

        clone.querySelector('input[name$="[medication_name]"]').readOnly=false;
        const q=clone.querySelector('[data-rx-qty]');if(q){q.disabled=true;q.required=false;clone.querySelector('[data-rx-unit]').textContent='';}
        container.appendChild(clone);
        index++;
    });

    form.addEventListener('submit', function (event) {
        for (const item of container.querySelectorAll('.prescription-item')) {
            const get = name =>
                item.querySelector(`[data-field="${name}"]`)?.value.trim() || '';

            const output = name =>
                item.querySelector(`[data-output="${name}"]`);

            const doseValue = get('dose-value');
            const doseUnit = get('dose-unit');

            if (!doseValue || !doseUnit) {
                event.preventDefault();
                window.VtChart.notify('Informe a quantidade e a unidade da dose.','error',true);
                return;
            }

            output('presentation').value = [
                get('presentation-type'),
                get('concentration-value'),
                get('concentration-unit')
            ].filter(Boolean).join(' - ');

            output('dose').value = `${doseValue} ${doseUnit}`;
            output('frequency').value = get('frequency-select');

            output('duration').value = [
                get('duration-value'),
                get('duration-unit')
            ].filter(Boolean).join(' ');
        }
    });
});
</script>