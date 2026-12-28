@php
    $currentEncounter = $medicalEncounters->first(fn($e) => $e->status === 'in_progress' && (int)$e->professional_user_id === (int)auth()->id());
    $prescriptions = \App\Models\MedicalPrescription::query()->with(['items','professional','unit'])
        ->where('patient_id',$patient->id)->where('network_id',$context?->network_id ?? -1)
        ->where('unit_id',$context?->unit_id ?? -1)->orderByDesc('prescribed_at')->orderByDesc('id')->get();
    $canCreate = $currentEncounter && auth()->user()->hasPermission('prescriptions.create');
    $rxCatalog = $canCreate ? \App\Services\DynamicPrescriptionCatalog::options((int)$currentEncounter->network_id,(int)$currentEncounter->unit_id) : [];
    $oldRows = old('items',[]);
    $rxOld = is_array($oldRows) ? array_slice(array_values(array_filter($oldRows,'is_array')),0,30) : [];
    $rxOld = array_map(fn($row)=>array_filter(array_intersect_key($row,array_flip(['pharmacy_medication_id','catalog_fingerprint','authorized_quantity','medication_name','presentation','dose','route','frequency','duration','instructions'])),fn($v)=>is_scalar($v)||$v===null),$rxOld);
    $rxCopyEnabled = $canCreate && \App\Services\PrescriptionCopy::authorized(auth()->user(),(int)$currentEncounter->network_id,(int)$currentEncounter->unit_id);
    $rxCopySources = [];
    $rxCopyLatest = null;
    if ($rxCopyEnabled) {
        foreach ($prescriptions->where('status','registered') as $source) {
            $payload = \App\Services\PrescriptionCopy::payload($source->status,$source->items,$source->general_instructions,$rxCatalog);
            $payload['label'] = $source->prescribed_at->format('d/m/Y H:i').' · '.$source->professional?->name;
            $rxCopySources[$source->id] = $payload;
            $rxCopyLatest ??= $source->id;
        }
    }
    $rxCopyOrigins = \Illuminate\Support\Facades\Schema::hasTable('medical_prescription_copies') && $prescriptions->isNotEmpty()
        ? \Illuminate\Support\Facades\DB::table('medical_prescription_copies as c')
            ->join('medical_prescriptions as o','o.id','=','c.source_prescription_id')
            ->whereIn('c.prescription_id',$prescriptions->pluck('id'))
            ->where('o.patient_id',$patient->id)->where('o.network_id',$context?->network_id ?? -1)->where('o.unit_id',$context?->unit_id ?? -1)
            ->pluck('o.prescribed_at','c.prescription_id') : collect();
    $rxCopyAllergies = $rxCopyEnabled && auth()->user()->hasPermission('medical_records.allergies.view',(int)$currentEncounter->network_id,(int)$currentEncounter->unit_id)
        ? \App\Services\PrescriptionCopy::allergies((int)$patient->id,(int)$currentEncounter->network_id,(int)$currentEncounter->unit_id) : [];
    $rxOldCopy = is_scalar(old('copied_from_prescription_id')) ? (int)old('copied_from_prescription_id') : 0;
    $rxCatalogMode = count($rxCatalog)>0 || collect($rxOld)->contains(fn($row)=>!empty($row['pharmacy_medication_id']));
    $rxEditing = $canCreate && $errors->any() && count($rxOld)>0;
@endphp
<style>
#vr .rx-shell{min-height:380px}
#vr .rx-shell .va-rail{display:flex;flex-direction:column;min-height:0}
#vr .rx-shell .va-controls{flex:none}
#vr .rx-shell .va-list{flex:1;min-height:0;max-height:none}
#vr .rx-shell .va-pane{display:flex;flex-direction:column;min-width:0;min-height:0}
#vr .rx-head{padding:18px 20px 12px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;border-bottom:1px solid #e2e8f0;flex:none}
#vr .rx-head h2{margin:0;color:#172b3a}
#vr .rx-head p{margin:2px 0 0;color:#64748b;font-size:13px}
#vr .rx-body{padding:12px 20px;min-height:0;overflow:auto;overscroll-behavior:contain;scrollbar-width:thin}
#vr .rx-history{flex:1}
#vr .rx-history h3{margin:0 0 10px}
#vr .rx-meta{font-size:12px;color:#64748b;margin-bottom:10px}
#vr .rx-medicine{padding:10px 12px;border:1px solid #e2e8f0;border-radius:9px;margin-bottom:8px;background:#f8fafb}
#vr .rx-medicine strong{overflow-wrap:anywhere;color:#172b3a}
#vr .rx-medicine p{margin:4px 0 0;white-space:pre-wrap;color:#475569;font-size:13px}
#vr .rx-list-wrap{border:1px solid #dce5e7;border-radius:9px;overflow-x:auto;margin:8px 0 12px;background:white}
#vr .rx-list{border-collapse:collapse;width:100%;min-width:720px;table-layout:fixed;text-align:left;font-size:13px}
#vr .rx-list caption{text-align:left;padding:9px 12px;color:#475569;font-size:12px;font-weight:600}
#vr .rx-list thead{background:#f4f7f8;color:#40566a;font-size:11px}
#vr .rx-list th,#vr .rx-list td{padding:9px 10px;vertical-align:top;overflow-wrap:anywhere;white-space:pre-wrap}
#vr .rx-list th:first-child{width:28%}
#vr .rx-list th:last-child{width:16%}
#vr .rx-list tbody tr{border-top:1px solid #e2e8f0}
#vr .rx-list .rx-list-note td{background:#fafcfc;border-top:0;padding-top:2px;color:#475569}
#vr .rx-list-note strong{color:#334155}
#vr .rx-list .rx-list-name{display:block;color:#172b3a;font-weight:600;white-space:normal}
#vr .rx-list small{display:block;margin-top:2px;color:#64748b;font-size:11px}
#vr .rx-duration-custom{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;margin-top:3px}
#vr .rx-duration-custom[hidden],#vr .rx-duration-legacy[hidden]{display:none!important}
#vr .rx-duration-legacy{color:#92400e;font-size:11px;overflow-wrap:anywhere;font-weight:400}
#vr .rx-review{border:1px solid #dce5e7;border-radius:8px;margin:0 0 10px;padding:7px 12px;background:#f8fafb}
#vr .rx-review summary{cursor:pointer;font-weight:600;color:#065f46;font-size:13px}
#vr .rx-review .rx-list-wrap{margin-bottom:2px}

#vr .rx-btn{border:1px solid #d4dce0;border-radius:8px;padding:8px 13px;color:#334155;background:#fff;font-weight:600;font-size:13px;cursor:pointer;white-space:nowrap;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
#vr .rx-btn:hover{border-color:#047857;color:#047857}
#vr .rx-primary{background:#047857;color:white;border-color:#047857}
#vr .rx-primary:hover{background:#065f46;color:white}
#vr .rx-btn:disabled{opacity:.5;cursor:not-allowed}
#vr .rx-editor:not([hidden]){display:flex;flex-direction:column;flex:1;min-height:0}
#vr .rx-editor .rx-body{flex:1}
#vr .rx-footer{border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding:10px 18px;background:#f8fafb;border-radius:0 0 14px 0;flex:none}
#vr .rx-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
#vr .rx-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px 12px}
#vr .rx-span{grid-column:1/-1}
#vr .rx-med-select{grid-column:span 2}
#vr .rx-field{display:flex;flex-direction:column;gap:3px;min-width:0;font-size:12px;font-weight:600;color:#334155}
#vr .rx-field :is(input,select,textarea){width:100%;min-width:0;border:1px solid #cbd5e1;border-radius:7px;background:white;padding:7px 10px;font-size:13px;font-weight:400;color:#172b3a;box-sizing:border-box}
#vr .rx-field :is(input,select,textarea):focus{outline:2px solid #059669;outline-offset:1px}
#vr .rx-field input[readonly]{background:#f4f7f8;color:#425466}
#vr .rx-field textarea{min-height:58px;resize:vertical}
#vr .rx-med-toolbar{display:flex;align-items:center;gap:12px;min-width:0;border-bottom:1px solid #e2e8f0;margin-bottom:10px;padding:0 0 7px}
#vr .rx-tabs{display:flex;flex:1 1 0;min-width:0;gap:4px;overflow:auto;padding:2px;scrollbar-width:thin}
#vr .rx-tabs button{flex:0 0 auto;display:block;max-width:min(420px,75vw);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;border-color:transparent;background:transparent;border-radius:7px;padding:8px 11px}
#vr .rx-tabs button:hover{background:#f1f5f4;color:#065f46}
#vr .rx-tabs button[aria-pressed=true]{border-color:transparent;background:#e6f8ef;color:#065f46}
#vr .rx-med-toolbar [data-rx-add]{flex:0 0 auto;color:#047857;border-color:#bed9ce}
#vr .rx-med-toolbar [data-rx-add]:hover{background:#edf9f3}
#vr .rx-source-bar{display:flex;justify-content:space-between;align-items:center;gap:8px 16px;flex-wrap:wrap;margin:0 0 12px;min-height:30px}
#vr .rx-source-bar [data-rx-remove]{border-color:transparent;background:transparent;color:#b42335;padding:5px 9px;font-weight:500}
#vr .rx-source-bar [data-rx-remove]:hover{background:#fff1f2}
#vr .rx-source-bar [data-rx-remove]:disabled{display:none}
@media(max-width:560px){#vr .rx-med-toolbar{flex-wrap:wrap;gap:6px}#vr .rx-tabs{flex:1 1 100%;order:1}#vr .rx-med-toolbar [data-rx-add]{margin-left:auto}#vr .rx-source-bar{gap:6px}}
#vr .rx-info{padding:9px 11px;font-size:12px;border:1px solid #dce6e9;border-radius:8px;background:#f7fafb;color:#40566a;white-space:pre-wrap;overflow-wrap:anywhere}
#vr .rx-info strong{color:#065f46}
#vr .rx-info p{margin:3px 0}
#vr .rx-info.rx-alert{border-color:#f1d497;background:#fffbeb;color:#854d0e}
#vr .rx-empty{font-size:13px;color:#64748b;margin:8px 0}
#vr .rx-error{margin:10px 20px 0;background:#fff1f2;color:#991b1b;border:1px solid #fecaca;border-radius:8px;padding:8px 10px;font-size:12px;flex:none;max-height:90px;overflow:auto}
#vr .rx-mode{display:flex;align-items:center;gap:14px;flex-wrap:wrap;font-size:13px}
#vr .rx-mode label{display:flex;align-items:center;gap:6px;cursor:pointer}
#vr .rx-mode input{accent-color:#047857}
#vr .rx-row-top{display:flex;justify-content:space-between;align-items:center;gap:8px;margin:4px 0 12px}
#vr .rx-general{margin-top:14px}
#vr .rx-mild{font-size:12px;color:#64748b}
@media(min-width:851px){#vr .rx-shell[data-rx-fit]{min-height:0;overflow:hidden;grid-template-rows:minmax(0,1fr)}}
@media(max-width:1100px){#vr .rx-grid{grid-template-columns:repeat(2,minmax(0,1fr))}#vr .rx-med-select{grid-column:auto}}
@media(max-width:850px){#vr .rx-shell .rx-body{padding:12px 14px;overflow:visible}#vr .rx-head{padding:14px}#vr .rx-shell .va-list{max-height:180px}#vr .rx-footer{border-radius:0 0 14px 14px}}
@media(max-width:520px){#vr .rx-grid{grid-template-columns:1fr}#vr .rx-footer .rx-actions{margin-left:auto}}
</style>
<div class="va-shell rx-shell" id="prescriptions-root">
    <aside class="va-rail" aria-label="Histórico de prescrições">
        <div class="va-controls">
            <h3>Histórico <span data-rx-history-count>{{ $prescriptions->count() }}</span></h3>
            <input type="search" data-rx-history-search aria-label="Buscar no histórico" placeholder="Buscar no histórico..." autocomplete="off">
        </div>
        <div class="va-list" data-rx-history-list>
            @foreach($prescriptions as $prescription)
                <button type="button" data-rx-history="{{ $prescription->id }}"
                    data-search="{{ $prescription->prescribed_at->format('d/m/Y H:i').' '.$prescription->professional?->name.' '.$prescription->items->pluck('medication_name')->implode(' ') }}"
                    aria-pressed="{{ $loop->first&&!$rxEditing?'true':'false' }}">
                    <b>{{ $prescription->prescribed_at->format('d/m/Y H:i') }}</b>
                    <small>{{ $prescription->professional?->name }} · {{ $prescription->items->count() }} medicamento(s)</small>
                </button>
            @endforeach
            <p class="rx-empty" data-rx-history-empty @if($prescriptions->isNotEmpty()) hidden @endif>{{ $prescriptions->isEmpty()?'Sem histórico disponível':'Nenhum resultado.' }}</p>
        </div>
    </aside>
    <div class="va-pane">
        <div class="rx-head">
            <div><h2>Prescrições Médicas</h2><p>Medicamentos prescritos nos atendimentos desta unidade.</p></div>
            @if($canCreate)
                <div class="rx-actions" data-rx-start-actions @if($rxEditing) hidden @endif>
                    @if($rxCopyLatest)
                        <button type="button" class="rx-btn" data-rx-copy="{{ $rxCopyLatest }}">Copiar última prescrição</button>
                    @endif
                    <button type="button" id="prescription-create" class="rx-btn rx-primary">Nova prescrição</button>
                </div>
            @endif
        </div>
        @if($errors->any())
            <div class="rx-error" role="alert"><strong>Confira os dados da prescrição:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <p class="rx-error" role="alert" data-rx-copy-error hidden></p>
        <section class="rx-body rx-history" data-rx-history-panel @if($rxEditing) hidden @endif>
            @foreach($prescriptions as $prescription)
                <article data-rx-record="{{ $prescription->id }}" @unless($loop->first) hidden @endunless>
                    <div class="rx-row-top">
                        <div><h3>Prescrição de {{ $prescription->prescribed_at->format('d/m/Y H:i') }}</h3>
                            <p class="rx-meta">{{ $prescription->professional?->name }} · {{ $prescription->unit?->name }}</p></div>
                        <div class="rx-actions">
                        @if(isset($rxCopySources[$prescription->id]))
                            <button type="button" class="rx-btn" data-rx-copy="{{ $prescription->id }}">Copiar prescrição</button>
                        @endif
                        @if(auth()->user()->hasPermission('prescriptions.print'))
                            <a class="rx-btn" target="_blank" rel="noopener noreferrer" href="{{ route('medical-prescriptions.print',$prescription) }}">Imprimir receita</a>
                        @endif
                        </div>
                    </div>
                    @if($rxCopyOrigins->has($prescription->id))
                        <p class="rx-mild">Originada de prescrição de {{ \Illuminate\Support\Carbon::parse($rxCopyOrigins->get($prescription->id))->format('d/m/Y H:i') }}.</p>
                    @endif
                    <div class="rx-list-wrap" tabindex="0" aria-label="Medicamentos e posologia da prescrição">
                        <table class="rx-list">
                            <caption>{{ $prescription->items->count() }} medicamento(s) nesta prescrição</caption>
                            <thead><tr><th scope="col">Medicamento</th><th scope="col">Dose por administração</th><th scope="col">Via</th><th scope="col">Frequência</th><th scope="col">Duração</th><th scope="col">Total autorizado</th></tr></thead>
                            <tbody>
                            @forelse($prescription->items as $item)
                                <tr>
                                    <td><strong class="rx-list-name">{{ $item->medication_name }}</strong>@if($item->presentation)<small>{{ $item->presentation }}</small>@endif<small>{{ $item->pharmacy_medication_id ? 'Catálogo da farmácia' : 'Prescrição externa' }}</small></td>
                                    <td>{{ $item->dose }}</td><td>{{ $item->route }}</td><td>{{ $item->frequency }}</td>
                                    <td>{{ $item->duration ?: 'Não informada' }}</td>
                                    <td>{{ $item->pharmacy_medication_id && $item->authorized_quantity !== null ? $item->authorized_quantity.' '.$item->authorized_unit : '—' }}</td>
                                </tr>
                                @if($item->instructions)<tr class="rx-list-note"><td colspan="6"><strong>Orientações de {{ $item->medication_name }}:</strong> {{ $item->instructions }}</td></tr>@endif
                            @empty
                                <tr><td colspan="6">Nenhum medicamento registrado.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($prescription->general_instructions)<div class="rx-info"><strong>Orientações gerais</strong><p>{{ $prescription->general_instructions }}</p></div>@endif
                </article>
            @endforeach
            <p class="rx-empty" data-rx-no-record @if($prescriptions->isNotEmpty()) hidden @endif>Nenhuma prescrição registrada nesta unidade.</p>
            @unless($canCreate)<p class="rx-mild">Consulta do histórico. A emissão exige atendimento em andamento sob sua responsabilidade e permissão para prescrever.</p>@endunless
        </section>
        @if($canCreate)
            <form method="POST" action="{{ route('medical-prescriptions.store',$currentEncounter) }}" id="prescription-form" class="rx-editor" @unless($rxEditing) hidden @endunless>
                @csrf
                <input type="hidden" name="copied_from_prescription_id" value="{{ $rxOldCopy ?: '' }}">
                <div class="rx-body">
                    <div class="rx-info rx-alert" data-rx-copy-notice hidden>
                        <strong data-rx-copy-label></strong>
                        <p>Revise cada medicamento, dose, via, frequência, duração e quantidade. A cópia ainda não é uma receita registrada.</p>
                        @if($rxCopyAllergies)
                            <p><strong>Alergias registradas nesta unidade:</strong> {{ implode(' · ', $rxCopyAllergies) }}</p>
                        @else
                            <p>Consulte as alergias do paciente antes de registrar. A ausência de alertas aqui não confirma ausência de alergias.</p>
                        @endif
                        <p>Não há cruzamento automático de alergias ou interações. Confira os alertas do catálogo e o prontuário.</p>
                        <label><input type="checkbox" name="copy_reviewed" value="1" disabled> Revisei todos os itens e as informações clínicas para esta nova prescrição.</label>
                    </div>
                    <div class="rx-med-toolbar" role="group" aria-label="Medicamentos da prescrição">
                        <div class="rx-tabs" data-rx-item-tabs aria-label="Medicamentos da nova prescrição"></div>
                        <button class="rx-btn" type="button" data-rx-add>+ Adicionar medicamento</button>
                    </div>
                    @unless($rxCatalog)<p class="rx-mild">Nenhum medicamento do catálogo está disponível para dispensação integrada neste contexto. A prescrição externa permanece disponível.</p>@endunless
                    <details class="rx-review" data-rx-review>
                        <summary>Ver todos os medicamentos da nova prescrição (<span data-rx-review-count>0</span>)</summary>
                        <div class="rx-list-wrap" tabindex="0" aria-label="Resumo da prescrição em preenchimento">
                            <table class="rx-list">
                                <thead><tr><th scope="col">Medicamento</th><th scope="col">Dose por administração</th><th scope="col">Via</th><th scope="col">Frequência</th><th scope="col">Duração</th><th scope="col">Total autorizado</th></tr></thead>
                                <tbody data-rx-review-items></tbody>
                            </table>
                        </div>
                    </details>
                    <div data-rx-items></div>
                    <label class="rx-field rx-general">Orientações gerais<textarea name="general_instructions" maxlength="10000" rows="2" placeholder="Orientações para a receita">{{ is_string(old('general_instructions'))?old('general_instructions'):'' }}</textarea></label>
                    <noscript><p class="rx-error">Ative o JavaScript para preencher a prescrição.</p></noscript>
                </div>
                <footer class="rx-footer">
                    <span data-rx-status class="rx-mild" aria-live="polite"></span>
                    <div class="rx-actions">
                        <button type="button" class="rx-btn" data-rx-cancel>Cancelar</button>
                        <button type="submit" class="rx-btn rx-primary" data-rx-register disabled>Registrar prescrição</button>
                    </div>
                </footer>
            </form>
            <template id="rx-item-template">
                <section data-rx-row>
                    <div class="rx-source-bar">
                        <div class="rx-mode" data-rx-mode role="group" aria-label="Tipo de prescrição">
                            @if($rxCatalogMode)<label><input type="radio" data-rx-catalog-mode> Catálogo da farmácia</label>@endif
                            <label><input type="radio" data-rx-external-mode> Prescrição externa</label>
                        </div>
                        <button type="button" class="rx-btn" data-rx-remove>Remover</button>
                    </div>
                    <div class="rx-grid">
                        @if($rxCatalogMode)
                        <div class="rx-span rx-grid" data-rx-catalog-fields hidden>
                            <label class="rx-field">Pesquisar medicamento<input type="search" data-rx-med-search placeholder="Nome, apresentação ou código" autocomplete="off"></label>
                            <label class="rx-field rx-med-select">Medicamento do catálogo<select data-field="pharmacy_medication_id"><option value="">Selecione</option></select></label>
                            <input type="hidden" data-field="catalog_fingerprint">
                            <div class="rx-info rx-span" data-rx-identity hidden></div>
                        </div>
                        @endif
                        <label class="rx-field" data-rx-name-wrap>Medicamento<input data-field="medication_name" maxlength="255" required placeholder="Nome do medicamento"></label>
                        <label class="rx-field" data-rx-presentation-wrap>Apresentação<input data-field="presentation" maxlength="255" placeholder="Apresentação e concentração"></label>
                        <label class="rx-field">Dose por administração<input data-field="dose" data-rx-external maxlength="255" required placeholder="Informe a dose e a unidade"></label><label class="rx-field" hidden>Dose por administração<select data-field="dose" data-rx-catalog disabled hidden><option value="">Selecione</option></select></label>
                        <label class="rx-field">Via de administração<input data-field="route" data-rx-external required maxlength="50" placeholder="Informe a via"></label><label class="rx-field" hidden>Via de administração<select data-field="route" data-rx-catalog disabled hidden><option value="">Selecione</option></select></label>
                        <label class="rx-field">Frequência<input data-field="frequency" data-rx-external required maxlength="255" placeholder="Informe a frequência"></label><label class="rx-field" hidden>Frequência<select data-field="frequency" data-rx-catalog disabled hidden><option value="">Selecione</option></select></label>
                        <div class="rx-field">
                            <label class="rx-field">Duração do tratamento
                                <select data-rx-duration-mode required>
                                    <option value="">Selecione</option>
                                    @foreach(\App\Services\PrescriptionDuration::PRESETS as $duration)
                                        <option value="{{ $duration }}">{{ $duration }}</option>
                                    @endforeach
                                    <option value="custom">Personalizar duração</option>
                                </select>
                            </label>
                            <input type="hidden" data-field="duration">
                            <div class="rx-duration-custom" data-rx-duration-custom hidden>
                                <label class="rx-field">Quantidade<input type="number" data-rx-duration-number min="1" max="9999" step="1" placeholder="Quantidade" disabled></label>
                                <label class="rx-field">Período<select data-rx-duration-unit disabled><option value="">Selecione</option>@foreach(\App\Services\PrescriptionDuration::UNITS as $key=>$labels)<option value="{{ $key }}">{{ ucfirst($labels[1]) }}</option>@endforeach</select></label>
                            </div>
                            <small class="rx-duration-legacy" data-rx-duration-legacy hidden></small>
                        </div>
                        <label class="rx-field" data-rx-quantity-wrap hidden>Quantidade total autorizada <span data-rx-unit></span><input type="number" data-field="authorized_quantity" min="0.001" max="999999999" step="0.001" disabled></label>
                        <div data-rx-technical class="rx-info rx-span" hidden></div>
                        <div data-rx-alerts class="rx-info rx-alert rx-span" hidden></div>
                        <label class="rx-field rx-span">Orientações específicas<textarea data-field="instructions" maxlength="10000" rows="2" placeholder="Orientações específicas (opcional)"></textarea></label>
                    </div>
                </section>
            </template>
        @endif
    </div>
</div>
<script>
(()=>{
    const root=document.getElementById('prescriptions-root');if(!root)return;
    const history=root.querySelector('[data-rx-history-panel]'), historyButtons=[...root.querySelectorAll('[data-rx-history]')], records=[...root.querySelectorAll('[data-rx-record]')];
    const form=root.querySelector('#prescription-form'), create=root.querySelector('#prescription-create'), startActions=root.querySelector('[data-rx-start-actions]');
    const fold=v=>String(v??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
    let historyId=historyButtons[0]?.dataset.rxHistory??null, dirty=false, submitting=false;
    const confirmAction=(title,message,label)=>window.VtChart?.ask
        ?window.VtChart.ask(title,message,label,true):Promise.resolve(false);
    const ask=async()=>!dirty||await confirmAction('Descartar prescrição?','Os dados não registrados serão perdidos.','Descartar');
    function historySelect(id){
        historyId=id;historyButtons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.rxHistory===id)));
        records.forEach(r=>r.hidden=r.dataset.rxRecord!==id);
        const empty=history.querySelector('[data-rx-no-record]');empty.hidden=!!id;empty.textContent=historyButtons.length?'Nenhuma prescrição corresponde à pesquisa.':'Nenhuma prescrição registrada nesta unidade.';
    }
    const search=root.querySelector('[data-rx-history-search]');
    function filterHistory(){
        const q=fold(search.value), found=historyButtons.filter(b=>{const match=fold(b.dataset.search).includes(q);b.hidden=!match;return match});
        root.querySelector('[data-rx-history-count]').textContent=found.length;
        root.querySelector('[data-rx-history-empty]').hidden=!!found.length;
        if(!found.some(b=>b.dataset.rxHistory===historyId))historySelect(found[0]?.dataset.rxHistory??null);
    }
    search.addEventListener('input',filterHistory);
    function showHistory(id){
        if(form){form.hidden=true;startActions.hidden=false;dirty=false;form.reset();setCopy(null);resetItems();}
        root.querySelector('[data-rx-copy-error]').hidden=true;
        history.hidden=false;historySelect(id);
    }
    historyButtons.forEach(b=>b.addEventListener('click',async()=>{if(submitting||form&&!form.hidden&&!await ask())return;showHistory(b.dataset.rxHistory)}));
    function fit(){
        root.removeAttribute('data-rx-fit');root.style.height='';
        if(window.innerWidth<=850)return;
        let top=root.getBoundingClientRect().top,bottom=document.documentElement.clientHeight,pad=0;
        for(let e=root.parentElement;e&&e!==document.body;e=e.parentElement){
            const s=getComputedStyle(e);pad+=parseFloat(s.paddingBottom)||0;
            if(/^(auto|scroll|hidden|clip)$/.test(s.overflowY)&&e.clientHeight>0){
                bottom=Math.min(bottom,e.getBoundingClientRect().top+e.clientTop+e.clientHeight);top+=e.scrollTop;break;
            }
        }
        const h=Math.floor(bottom-top-pad-12);
        if(h>=310){root.style.height=h+'px';root.setAttribute('data-rx-fit','');}
    }
    window.addEventListener('resize',fit);document.fonts?.ready.then(fit);fit();
    if(!form)return;
    const catalog=Object.values(@json($rxCatalog)), oldItems=@json($rxOld), copySources=@json($rxCopySources);
    const copyInput=form.elements.copied_from_prescription_id, copyReview=form.elements.copy_reviewed;
    const copyNotice=form.querySelector('[data-rx-copy-notice]'), copyError=root.querySelector('[data-rx-copy-error]');
    function setCopy(id){
        copyInput.value=id||'';copyNotice.hidden=!id;copyReview.disabled=!id;copyReview.required=!!id;copyReview.checked=false;
        if(id)copyNotice.querySelector('[data-rx-copy-label]').textContent='Cópia de '+(copySources[id]?.label||'prescrição anterior');
    }
    function openEditor(){
        history.hidden=true;form.hidden=false;startActions.hidden=true;copyError.hidden=true;
        historyButtons.forEach(b=>b.setAttribute('aria-pressed','false'));
    }
    root.querySelectorAll('[data-rx-copy]').forEach(button=>button.addEventListener('click',async()=>{
        if(submitting)return;
        const id=button.dataset.rxCopy, source=copySources[id];
        if(!source||source.blocked){copyError.textContent=source?.blocked||'Prescrição indisponível para cópia.';copyError.hidden=false;return;}
        if(!form.hidden&&!await ask())return;
        form.reset();items.replaceChildren();serial=0;active=null;
        for(const item of source.items)addRow(item);
        form.elements.general_instructions.value=source.general_instructions;
        setCopy(id);dirty=true;refresh();openEditor();
    }));
    const durationPresets=@json(\App\Services\PrescriptionDuration::PRESETS), durationUnits=@json(\App\Services\PrescriptionDuration::UNITS);
    const items=form.querySelector('[data-rx-items]'), tabs=form.querySelector('[data-rx-item-tabs]');
    const template=root.querySelector('#rx-item-template'), add=form.querySelector('[data-rx-add]'), status=form.querySelector('[data-rx-status]');
    let serial=0, active=null;
    const field=(row,name,mode='')=>row.querySelector('[data-field="'+name+'"]'+(mode?'[data-rx-'+mode+']':''));
    const rows=()=>[...items.querySelectorAll('[data-rx-row]')];
    const getOption=row=>catalog.find(m=>String(m.id)===field(row,'pharmacy_medication_id')?.value);
    function decodeDuration(value){
        if(durationPresets.includes(value))return {mode:value};
        const m=/^([1-9][0-9]{0,3}) (.+)$/.exec(value);
        if(m)for(const [unit,labels] of Object.entries(durationUnits)){
            if(m[2]===labels[Number(m[1])===1?0:1])return {mode:'custom',number:m[1],unit};
        }
        return {mode:'',legacy:value};
    }
    function encodeDuration(mode,number,unit){
        if(durationPresets.includes(mode))return mode;
        if(mode==='custom'&&/^[1-9][0-9]{0,3}$/.test(number)&&Object.hasOwn(durationUnits,unit))
            return number+' '+durationUnits[unit][Number(number)===1?0:1];
        return '';
    }
    function syncDuration(row,clearLegacy=true){
        const mode=row.querySelector('[data-rx-duration-mode]');
        const custom=row.querySelector('[data-rx-duration-custom]');
        const number=row.querySelector('[data-rx-duration-number]'),unit=row.querySelector('[data-rx-duration-unit]');
        const isCustom=mode.value==='custom';
        custom.hidden=!isCustom;number.disabled=unit.disabled=!isCustom;number.required=unit.required=isCustom;
        field(row,'duration').value=encodeDuration(mode.value,number.value,unit.value);
        number.setCustomValidity(isCustom&&number.value&&!/^[1-9][0-9]{0,3}$/.test(number.value)?'Informe um número inteiro positivo.':'');
        if(clearLegacy){const legacy=row.querySelector('[data-rx-duration-legacy]');legacy.hidden=true;legacy.textContent='';}
    }
    function setDuration(row,value=''){
        const decoded=decodeDuration(String(value??''));
        row.querySelector('[data-rx-duration-mode]').value=decoded.mode;
        row.querySelector('[data-rx-duration-number]').value=decoded.number??'';
        row.querySelector('[data-rx-duration-unit]').value=decoded.unit??'';
        const legacy=row.querySelector('[data-rx-duration-legacy]');
        legacy.hidden=!decoded.legacy;
        legacy.textContent=decoded.legacy?'Duração anterior: '+decoded.legacy+' — selecione novamente a duração.':'';
        syncDuration(row,false);
    }
    function renderReview(){
        const body=form.querySelector('[data-rx-review-items]'),list=rows();
        form.querySelector('[data-rx-review-count]').textContent=list.length;
        body.replaceChildren();
        const text=v=>String(v??'').trim()||'—';
        for(const [i,r] of list.entries()){
            const integrated=!!r.querySelector('[data-rx-catalog-mode]')?.checked;
            const mode=integrated?'catalog':'external';
            const tr=document.createElement('tr'),name=document.createElement('td');
            const strong=document.createElement('strong');strong.className='rx-list-name';strong.textContent=(i+1)+'. '+(field(r,'medication_name').value.trim()||'Medicamento não selecionado');name.append(strong);
            const p=field(r,'presentation').value.trim();
            if(p){const small=document.createElement('small');small.textContent=p;name.append(small);}
            const source=document.createElement('small');source.textContent=integrated?'Catálogo da farmácia':'Prescrição externa';name.append(source);tr.append(name);
            const m=integrated?getOption(r):null, qty=field(r,'authorized_quantity').value;
            for(const v of [field(r,'dose',mode).value,field(r,'route',mode).value,field(r,'frequency',mode).value,field(r,'duration').value,integrated&&qty?qty+' '+(m?.unit_label||m?.unit||''):'']){
                const td=document.createElement('td');td.textContent=text(v);tr.append(td);
            }
            body.append(tr);
            const instructions=field(r,'instructions').value.trim();
            if(instructions){
                const note=document.createElement('tr');note.className='rx-list-note';const td=document.createElement('td');td.colSpan=6;
                const b=document.createElement('strong');b.textContent='Orientações do item '+(i+1)+': ';td.append(b,document.createTextNode(instructions));note.append(td);body.append(note);
            }
        }
    }
    function optionList(node,values,chosen='',placeholder='Selecione'){
        node.replaceChildren(new Option(placeholder,''));
        for(const value of values)node.add(new Option(value,value));
        node.value=chosen;
    }
    function catalogSearch(row,chosen=''){
        const select=field(row,'pharmacy_medication_id');if(!select)return;
        const q=fold(row.querySelector('[data-rx-med-search]').value);
        select.replaceChildren(new Option('Selecione',''));
        for(const m of catalog){if(String(m.id)===chosen||fold([m.name,m.presentation,m.code,m.trade_name].join(' ')).includes(q))select.add(new Option(m.name+' · '+m.presentation,String(m.id)));}
        select.value=chosen;
    }
    function details(row,m){
        const identity=row.querySelector('[data-rx-identity]'),technical=row.querySelector('[data-rx-technical]'),alerts=row.querySelector('[data-rx-alerts]');
        for(const e of [identity,technical,alerts])if(e){e.hidden=true;e.replaceChildren();}
        if(!m)return;
        const line=(e,title,value)=>{if(value===null||value===undefined||value==='')return;const p=document.createElement('p'),b=document.createElement('strong');b.textContent=title+': ';p.append(b,document.createTextNode(String(value)));e.append(p);e.hidden=false;};
        line(identity,'Composição',m.composition.join(' · '));
        line(technical,'Dose de referência cadastrada',[m.dose_min!=null?'mín. '+m.dose_min:'',m.dose_max!=null?'máx. '+m.dose_max:'',m.dose_unit||''].filter(Boolean).join(' · '));
        line(technical,'Intervalo cadastrado',[m.interval_min!=null?'mín. '+m.interval_min+' min':'',m.interval_max!=null?'máx. '+m.interval_max+' min':''].filter(Boolean).join(' · '));
        line(technical,'Posologia de referência',m.reference_posology);line(technical,'Orientações cadastradas',m.instructions);line(technical,'Fonte técnica',m.technical_reference);
        line(alerts,'Classificações',[m.high_alert?'Alta vigilância':'',m.controlled?'Controle especial':'',m.antimicrobial?'Antimicrobiano':''].filter(Boolean).join(' · '));
        line(alerts,'Alertas cadastrados',m.alerts);line(alerts,'Interações cadastradas',m.interactions);line(alerts,'Contraindicações cadastradas',m.contraindications);
    }
    function setMode(row,isCatalog,restore=null){
        const mode=row.querySelector('[data-rx-catalog-mode]');
        isCatalog=!!mode&&isCatalog;
        if(mode)mode.checked=isCatalog;
        row.querySelector('[data-rx-external-mode]').checked=!isCatalog;
        const area=row.querySelector('[data-rx-catalog-fields]');
        if(area){area.hidden=!isCatalog;for(const e of area.querySelectorAll('input,select'))e.disabled=!isCatalog;}
        for(const key of ['dose','route','frequency'])for(const kind of ['external','catalog']){
            const el=field(row,key,kind),visible=(kind==='catalog')===isCatalog;el.hidden=!visible;el.closest("label").hidden=!visible;el.disabled=!visible;el.required=visible;
            el.value='';
        }
        const name=field(row,'medication_name'),presentation=field(row,'presentation'),qty=field(row,'authorized_quantity');
        name.readOnly=isCatalog;presentation.readOnly=isCatalog;name.required=!isCatalog;row.querySelector('[data-rx-name-wrap]').hidden=isCatalog;row.querySelector('[data-rx-presentation-wrap]').hidden=isCatalog;
        row.querySelector('[data-rx-quantity-wrap]').hidden=!isCatalog;qty.disabled=!isCatalog;qty.required=isCatalog;
        if(area){field(row,'pharmacy_medication_id').required=isCatalog;catalogSearch(row,restore?String(restore.pharmacy_medication_id??''):'');}
        if(isCatalog)applyMedicine(row,restore);
        else{details(row,null);if(!restore)for(const k of ['medication_name','presentation','instructions','authorized_quantity'])field(row,k).value='';}
        if(restore)for(const key of ['instructions','authorized_quantity'])field(row,key).value=String(restore[key]??'');
        setDuration(row,restore?.duration??'');
        if(restore&&!isCatalog){field(row,'dose','external').value=String(restore.dose??'');name.value=String(restore.medication_name??'');presentation.value=String(restore.presentation??'');field(row,'route','external').value=String(restore.route??'');field(row,'frequency','external').value=String(restore.frequency??'');}
    }
    function applyMedicine(row,restore=null){
        const m=getOption(row);row.dataset.rxMedication=String(m?.id??'');const fp=field(row,'catalog_fingerprint');
        const previous=restore?.catalog_fingerprint??'';
        fp.value=restore?String(previous):m?.fingerprint??'';
        field(row,'medication_name').value=m?.name??'';field(row,'presentation').value=m?.presentation??'';
        optionList(field(row,'dose','catalog'),m?.dose_options??[],restore?.dose??'',m&&!m.dose_options?.length?'Sem doses cadastradas na farmácia':'Selecione');
        field(row,'dose','catalog').setCustomValidity(m&&!m.dose_options?.length?'A farmácia ainda não publicou doses selecionáveis para este medicamento.':'');
        optionList(field(row,'route','catalog'),m?.routes??[],restore?.route??'');
        optionList(field(row,'frequency','catalog'),m?.frequencies??[],restore?.frequency??'');
        row.querySelector('[data-rx-unit]').textContent=m?'('+(m.unit_label||m.unit)+')':'';
        if(!restore){setDuration(row);for(const k of ['instructions','authorized_quantity'])field(row,k).value='';}
        details(row,m);
        if(restore&&m&&previous!==m.fingerprint){
            // Never silently accept a new published configuration after an error.
            field(row,'pharmacy_medication_id').setCustomValidity('O cadastro mudou. Selecione primeiro a opção vazia e depois o medicamento novamente.');
        }else field(row,'pharmacy_medication_id').setCustomValidity('');
    }
    function selectRow(row){active=row;rows().forEach(r=>r.hidden=r!==row);[...tabs.children].forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.row===row?.dataset.rxRow)));}
    function refresh(){
        if(copyInput.value)copyReview.checked=false;
        const list=rows();tabs.replaceChildren();
        for(const [i,r] of list.entries()){
            const b=document.createElement('button');b.type='button';b.className='rx-btn';b.dataset.row=r.dataset.rxRow;
            b.textContent=(i+1)+'. '+(field(r,'medication_name').value.trim()||'Medicamento');b.title=b.textContent;b.onclick=()=>selectRow(r);tabs.append(b);
            r.querySelector('[data-rx-remove]').disabled=list.length===1;
        }
        selectRow(active&&list.includes(active)?active:list[0]);add.disabled=list.length>=30;
        status.textContent=list.length+' medicamento(s) · '+(dirty?'Não registrada':'');
        renderReview();
    }
    function addRow(restore=null){
        if(rows().length>=30)return;
        const row=template.content.firstElementChild.cloneNode(true);row.dataset.rxRow=String(serial++);
        for(const el of row.querySelectorAll('[data-field]'))el.name='items['+row.dataset.rxRow+']['+el.dataset.field+']';
        for(const el of row.querySelectorAll('[data-rx-mode] input'))el.name='rx_mode_'+row.dataset.rxRow;
        // Radio names are for local grouping only; controller ignores them.
        items.append(row);
        setMode(row,restore?!!restore.pharmacy_medication_id:!!catalog.length,restore);
        for(const el of row.querySelectorAll('[data-rx-duration-mode],[data-rx-duration-number],[data-rx-duration-unit]')){
            el.addEventListener('input',()=>syncDuration(row));
            el.addEventListener('change',()=>syncDuration(row));
        }
        const modeChange=async next=>{
            const before=!next;
            if(rowHasData(row)&&!await confirmAction('Alterar tipo de prescrição?','Os dados deste medicamento serão limpos.','Alterar')){
                row.querySelector('[data-rx-catalog-mode]').checked=before;row.querySelector('[data-rx-external-mode]').checked=!before;return;
            }
            setMode(row,next);dirty=true;refresh();
        };
        row.querySelector('[data-rx-catalog-mode]')?.addEventListener('change',()=>modeChange(true));
        row.querySelector('[data-rx-external-mode]').addEventListener('change',()=>{if(row.querySelector('[data-rx-catalog-mode]'))modeChange(false);});
        row.querySelector('[data-rx-med-search]')?.addEventListener('input',()=>catalogSearch(row,field(row,'pharmacy_medication_id').value));
        field(row,'pharmacy_medication_id')?.addEventListener('change',async e=>{
            const next=e.target.value, before=row.dataset.rxMedication||'';
            if(before&&next!==before&&rowHasData(row)&&!await confirmAction('Trocar medicamento?','A dose, frequência e demais orientações deste item serão limpas.','Trocar')){
                catalogSearch(row,before);return;
            }
            applyMedicine(row);dirty=true;refresh();
        });
        row.querySelector('[data-rx-remove]').addEventListener('click',async()=>{if(rows().length===1)return;if(!await confirmRemove())return;row.remove();dirty=true;refresh()});
        field(row,'medication_name').addEventListener('change',refresh);active=row;refresh();
    }
    function rowHasData(row){return !!row.querySelector('[data-rx-duration-mode]').value||!row.querySelector('[data-rx-duration-legacy]').hidden||['medication_name','presentation','instructions','authorized_quantity'].some(k=>field(row,k).value.trim())||['dose','route','frequency'].some(k=>['catalog','external'].some(mode=>field(row,k,mode).value));}
    async function confirmRemove(){return confirmAction('Remover medicamento?','Os dados deste item serão descartados.','Remover');}
    function resetItems(){form.querySelector('[data-rx-review]').open=false;items.replaceChildren();serial=0;active=null;addRow();dirty=false;refresh();}
    if(oldItems.length){for(const row of oldItems)addRow(row);dirty=true;refresh();}else resetItems();
    setCopy(copyInput.value||null);
    create.addEventListener('click',()=>{setCopy(null);openEditor();});
    add.addEventListener('click',()=>{addRow();dirty=true;refresh()});
    form.querySelector('[data-rx-cancel]').addEventListener('click',async()=>{if(await ask())showHistory(historyId)});
    form.addEventListener('input',e=>{if(e.target!==copyReview&&!e.target.matches('[data-rx-med-search]')){copyReview.checked=false;dirty=true;status.textContent=rows().length+' medicamento(s) · Não registrada';}});
    form.addEventListener('input',()=>renderReview());
    form.addEventListener('change',()=>renderReview());
    let invalidInTurn=false;
    form.addEventListener('invalid',e=>{
        const row=e.target.closest('[data-rx-row]');
        if(!invalidInTurn){invalidInTurn=true;if(row)selectRow(row);setTimeout(()=>invalidInTurn=false,0);}
    },true);
    document.addEventListener('submit',e=>{
        // The chart handles confirmation at the parent page; cancelled submits do not lock the editor.
        if(e.target===form&&!e.defaultPrevented)submitting=true;
    });
    if(window.VtChart)window.VtChart.dirty=()=>submitting?'busy':dirty&&!form.hidden;
    window.addEventListener('pageshow',()=>{submitting=false;form.querySelector('[data-rx-register]').disabled=false;});
    window.addEventListener('vitallis:pending-navigation',e=>{e.detail.dirty=e.detail.dirty||(dirty&&!form.hidden)});
    window.addEventListener('vitallis:navigation-approved',()=>submitting=true);
    window.addEventListener('beforeunload',e=>{if(dirty&&!submitting&&!window.VtChart?.leaving&&!form.hidden){e.preventDefault();e.returnValue='';}});
    form.querySelector('[data-rx-register]').disabled=false;
})();
</script>
