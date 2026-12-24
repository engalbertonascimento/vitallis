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
$steps = [
                        'Avaliação inicial' => [
                            'chief_complaint' => ['Queixa principal', 'textarea'],
                            'symptom_duration' => ['Tempo de evolução', 'text'],

                            'medical_history' => ['Antecedentes pessoais e familiares', 'textarea'],
                            'allergies' => ['Alergias e reações', 'textarea'],
                            'current_medications' => ['Medicamentos em uso', 'textarea'],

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
                        'Observações' => [
                            'nursing_notes' => ['Observações de enfermagem', 'textarea'],
                            'referral' => ['Encaminhamento', 'textarea'],
                        ],
                    ];

    $selected = $assessments->firstWhere('id', (int) request('nursing_id')) ?? $assessments->first();
    $editing = $canCreateNursing && (request('nursing_new') === '1' || $errors->any());
@endphp
<style>
#nursing-root{padding:8px; font-size:12px; color:#334155} #nursing-root .nr-layout{display:grid;grid-template-columns:minmax(180px,24%) minmax(0,1fr);gap:10px} #nursing-root .nr-panel{border:1px solid #e2e8f0;border-radius:8px;padding:10px;min-width:0;background:white} #nursing-root .nr-list{max-height:380px;overflow:auto} #nursing-root .nr-link{display:block;padding:9px;border:1px solid #e2e8f0;border-radius:6px;margin-bottom:6px;text-decoration:none;color:inherit} #nursing-root .nr-active{background:#ecfdf5;border-color:#059669} #nursing-root .nr-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0} #nursing-root .nr-tabs button{padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px} #nursing-root .nr-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px} #nursing-root label{display:block;font-weight:600;margin-bottom:3px} #nursing-root input,#nursing-root textarea{width:100%;border:1px solid #cbd5e1;border-radius:5px;padding:6px;font-size:12px;background:white;color:#334155} #nursing-root :disabled{background:#f8fafc;opacity:1;color:#334155} #nursing-root textarea{resize:vertical} #nursing-root .nr-wide{grid-column:span 3} #nursing-root .nr-hide{display:none} @media(max-width:700px){#nursing-root .nr-layout{grid-template-columns:1fr}#nursing-root .nr-grid{grid-template-columns:1fr}#nursing-root .nr-wide{grid-column:auto}}
</style>
<div id="nursing-root">
<div class="nr-layout">
<aside class="nr-panel"><div class="flex items-center justify-between mb-2"><b>Histórico de acolhimentos</b></div>
@if($canCreateNursing)<a class="nr-link nr-active" href="{{ route('patients.show',['patient'=>$patient->id,'tab'=>'nursing','nursing_new'=>1]) }}">+ Novo acolhimento</a>@endif
<div class="nr-list">
@forelse($assessments as $assessment)
<a class="nr-link {{ !$editing && $selected?->id === $assessment->id ? 'nr-active' : '' }}" href="{{ route('patients.show',['patient'=>$patient->id,'tab'=>'nursing','nursing_id'=>$assessment->id]) }}"><b>{{ $assessment->created_at->format('d/m/Y H:i') }}</b><div>{{ $assessment->professional?->name ?? 'Profissional não informado' }}</div><small>{{ $assessment->unit?->name }}</small></a>
@empty <p>Nenhum acolhimento registrado nesta unidade.</p> @endforelse
</div></aside>
<section class="nr-panel">
@if($errors->any())<div class="text-red-700 mb-2">{{ $errors->first() }}</div>@endif
@if($editing || $selected)
<div class="flex justify-between items-center"><b>{{ $editing ? 'Novo acolhimento' : 'Acolhimento registrado' }}</b><small>{{ $editing ? 'Preenchimento' : 'Somente leitura' }}</small></div>
@if($editing)<form method="POST" action="{{ route('nursing.store',$patient) }}">@csrf @endif
<div class="nr-tabs" role="group" aria-label="Seções do acolhimento">
@foreach($steps as $name=>$fields)<button type="button" data-nr-tab="{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="{{ $loop->first ? 'nr-active' : '' }}">{{ $name }}</button>@endforeach
</div>
@foreach($steps as $name=>$fields)
<div data-nr-pane="{{ $loop->index }}" class="nr-grid {{ $loop->first ? '' : 'nr-hide' }}">
@foreach($fields as $field=>[$label,$type])
@continue($field==='allergies' && !$canAllergies)
<div class="{{ $type==='textarea' ? 'nr-wide' : '' }}"><label for="nr-{{ $field }}">{{ $label }}</label>
@if($type==='textarea')<textarea id="nr-{{ $field }}" name="{{ $field }}" rows="2" @disabled(!$editing)>{{ $editing ? old($field) : $selected->{$field} }}</textarea>
@else<input id="nr-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $editing ? old($field) : $selected->{$field} }}" @if($type==='number') step="any" @endif @disabled(!$editing)>@endif
</div>
@endforeach
</div>
@endforeach
@if($editing)<div class="mt-3 flex justify-end gap-2"><a class="nr-link" href="{{ route('patients.show',['patient'=>$patient->id,'tab'=>'nursing']) }}">Cancelar</a><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-white">Salvar acolhimento</button></div></form>@endif
@else<p>Selecione um acolhimento no histórico.</p>@endif
</section></div></div>
<script>
(()=>{const r=document.getElementById('nursing-root');if(!r)return;const buttons=[...r.querySelectorAll('[data-nr-tab]')];buttons.forEach(b=>b.addEventListener('click',()=>{buttons.forEach(x=>{x.classList.toggle('nr-active',x===b);x.setAttribute('aria-pressed',String(x===b));});r.querySelectorAll('[data-nr-pane]').forEach(p=>p.classList.toggle('nr-hide',p.dataset.nrPane!==b.dataset.nrTab));}));})();
</script>
