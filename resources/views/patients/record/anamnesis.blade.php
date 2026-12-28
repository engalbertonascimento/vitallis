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
    $intake = null;
    if ($canNursing && $context && $currentEncounter && $currentEncounter->appointment_id) {
        $intake = \App\Models\NursingAssessment::query()->where('patient_id', $patient->id)
            ->where('network_id', $context->network_id)->where('unit_id', $context->unit_id)
            ->where('appointment_id', $currentEncounter->appointment_id)->latest('created_at')->orderByDesc('id')->first();
    }
@endphp
<style>
#vr #vitallis-anamnesis{padding:10px;font-size:13px;line-height:1.4}
#vr .an-layout{display:grid;grid-template-columns:minmax(180px,22%) minmax(0,1fr);gap:10px}
#vr .an-card{border:1px solid #dce5e7;border-radius:8px;padding:10px;min-width:0}
#vr .an-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
#vr .an-fields label{display:block;font-weight:600;margin-bottom:3px}
#vr .an-fields textarea{width:100%;box-sizing:border-box;min-height:64px;height:76px;resize:vertical;border:1px solid #cbd5e1;border-radius:6px;padding:6px;font:inherit}
#vr .an-fields>div:first-child{grid-column:1/-1}
#vr .an-fields>div:first-child textarea{height:52px;min-height:52px}
#vr .an-list{max-height:340px;overflow:auto;display:grid;gap:5px}
#vr .an-list button{display:block;text-align:left;width:100%;padding:7px;border:1px solid #dce5e7;border-radius:6px;background:white;cursor:pointer}
#vr .an-list button[aria-pressed=true]{background:#ecfdf5;border-color:#059669}
#vr .an-save{background:#047857;color:white;padding:7px 14px;border-radius:6px;font-weight:600}
#vr .an-meta{color:#536878;font-size:12px;margin:4px 0 8px}
#vr .an-text{white-space:pre-wrap;overflow-wrap:anywhere;margin:3px 0 8px}
#vr .an-ref{margin-bottom:8px;background:#f7fafb}
#vr .an-ref summary{cursor:pointer;font-weight:600;color:#065f46}
#vr .an-panel[hidden]{display:none!important}
@media(max-width:850px){#vr .an-layout{grid-template-columns:1fr}#vr .an-list{max-height:150px}}
@media(max-width:600px){#vr .an-fields{grid-template-columns:1fr}}
</style>
<div id="vitallis-anamnesis">
 <div class="an-layout">
  <aside class="an-card">
   <b>Anamneses</b><p class="an-meta">{{ $history->count() }} registros anteriores</p>
   <div class="an-list">
    <button type="button" data-an-target="an-current" aria-pressed="true">Atendimento atual</button>
    @foreach($history as $encounter)
     <button type="button" data-an-target="an-history-{{ $encounter->id }}" aria-pressed="false">{{ $encounter->started_at?->format('d/m/Y H:i') }}<br><span class="an-meta">{{ $encounter->professional?->name }}</span></button>
    @endforeach
   </div>
  </aside>
  <main class="an-card">
   <section id="an-current" class="an-panel">
    <b>Anamnese do atendimento atual</b>
    @if($currentEncounter)<p class="an-meta">#{{ $currentEncounter->id }} · {{ $currentEncounter->professional?->name }} · {{ $currentEncounter->unit?->name }}</p>@endif
    @if($errors->any())<p role="alert" class="vt-safety-note" data-error>{{ $errors->first() }}</p>@endif
    @if($intake)
     <details class="an-card an-ref"><summary>Acolhimento deste atendimento · {{ $intake->created_at?->format('d/m/Y H:i') }}</summary>
      @foreach(['chief_complaint'=>'Queixa informada','symptom_duration'=>'Duração dos sintomas','medical_history'=>'Histórico informado','lifestyle'=>'Hábitos de vida'] as $key=>$label)
       <b>{{ $label }}</b><p class="an-text">{{ $intake->{$key} ?? 'Não informado' }}</p>
      @endforeach
     </details>
    @endif
    @if($canCreate)
     <form method="POST" data-vt-clinic="4" data-vt-retry="{{ $errors->any() ? 1 : 0 }}" action="{{ route('medical-anamnesis.update', $currentEncounter) }}">
      @csrf @method('PUT')
      <div class="an-fields">
       @foreach($fields as $field=>$label)
        <div><label for="anamnesis-{{ $field }}">{{ $label }}</label><textarea id="anamnesis-{{ $field }}" name="{{ $field }}" @if($errors->has($field)) aria-invalid="true" @endif maxlength="{{ $field === 'chief_complaint' ? 10000 : 30000 }}">{{ old($field, $currentEncounter->{$field}) }}</textarea></div>
       @endforeach
      </div>
      <div style="display:flex;justify-content:flex-end;margin-top:8px"><button class="an-save" type="submit">Salvar Anamnese</button></div>
     </form>
    @elseif($currentEncounter)
     <p class="an-meta">Consulta somente leitura.</p>
     @foreach($fields as $field=>$label)<b>{{ $label }}</b><p class="an-text">{{ $currentEncounter->{$field} ?: 'Não informado.' }}</p>@endforeach
    @else
     <p class="an-meta">Inicie um atendimento pela Agenda para registrar a anamnese.</p>
    @endif
   </section>
   @foreach($history as $encounter)
    <section id="an-history-{{ $encounter->id }}" class="an-panel" hidden>
     <b>Anamnese anterior</b><p class="an-meta">{{ $encounter->started_at?->format('d/m/Y H:i') }} · {{ $encounter->professional?->name }} · {{ $encounter->unit?->name }}</p>
     @foreach($fields as $field=>$label)<b>{{ $label }}</b><p class="an-text">{{ $encounter->{$field} ?: 'Não informado.' }}</p>@endforeach
    </section>
   @endforeach
  </main>
 </div>
</div>
<script>
(()=>{const root=document.getElementById('vitallis-anamnesis');if(!root)return;const buttons=root.querySelectorAll('[data-an-target]');const panels=root.querySelectorAll('.an-panel');for(const b of buttons)b.addEventListener('click',()=>{for(const p of panels)p.hidden=p.id!==b.dataset.anTarget;for(const x of buttons)x.setAttribute('aria-pressed',String(x===b));});})();
</script>