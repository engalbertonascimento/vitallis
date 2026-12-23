@php
    // Somente leitura, com as mesmas autorizações das abas detalhadas.
    $tabUrl = fn($tab) => route('patients.show',['patient'=>$patient->id,'tab'=>$tab]);
    $scopeQuery = fn($model) => $model::query()->where('patient_id',$patient->id)
        ->where('network_id',$context->network_id)->where('unit_id',$context->unit_id);
    $problems = collect(); $problemCount = 0;
    if ($canProblems && $conditionsScope) {
        $problemQuery = $conditionsService::entries($patient,$conditionsScope)
            ->where('kind','problem')->whereIn('status',['active','monitoring']);
        $problemCount = (clone $problemQuery)->count();
        $problems = $problemQuery->orderByDesc('updated_at')->orderByDesc('id')->limit(2)->get();
    }
    $examRows = collect(); $examCount = 0;
    if (isset($visible['exams'])) {
        $examQuery = \Illuminate\Support\Facades\DB::table('medical_exam_request_items as i')
            ->join('medical_exam_requests as r','r.id','=','i.medical_exam_request_id')
            ->leftJoin('users as u','u.id','=','r.professional_user_id')
            ->where('r.patient_id',$patient->id)->where('r.network_id',$context->network_id)
            ->where('r.unit_id',$context->unit_id);
        $examCount = (clone $examQuery)->count();
        $examRows = $examQuery->orderByDesc('r.requested_at')->orderByDesc('r.id')->orderBy('i.id')
            ->limit(3)->get(['i.exam_name','r.requested_at','r.status','u.name as professional_name']);
    }
    $prescriptions = isset($visible['prescriptions']) ?
        $scopeQuery(\App\Models\MedicalPrescription::class)->with('items')
            ->orderByDesc('prescribed_at')->orderByDesc('id')->limit(2)->get() : collect();
    $lastVisit = isset($visible['encounters']) ? $medicalEncounters->first() : null;
    $lastEvolution = isset($visible['evolutions']) ?
        $scopeQuery(\App\Models\ClinicalEvolution::class)->with('professional')
            ->orderByDesc('recorded_at')->orderByDesc('id')->first() : null;
    $date = fn($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';
    $examStatus = fn($status) => ['requested'=>'Solicitado','cancelled'=>'Cancelado'][$status] ?? ($status ?: 'Não informado');
@endphp
<style>
#vr.vr-compact-summary .vr-id{padding:10px 16px;gap:12px}
#vr.vr-compact-summary .vr-avatar{width:42px;height:42px;font-size:18px}
#vr.vr-compact-summary .vr-tabs{margin:10px 0 8px;gap:5px}
#vr.vr-compact-summary .vr-tabs a{padding:7px 12px}
#vr .rs-wrap{padding:12px;color:#172b3a;font-size:13px;line-height:1.35}
#vr .rs-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;align-items:stretch}
#vr .rs-card{min-width:0;border:1px solid #dce5e7;border-radius:10px;padding:10px 12px;background:#fff}
#vr .rs-head{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:7px}
#vr .rs-head h2{font-size:14px;font-weight:650;margin:0;white-space:normal}
#vr .rs-head a,#vr .rs-link{font-size:12px;font-weight:600;color:#047857;text-decoration:none;white-space:nowrap}
#vr .rs-head a:hover,#vr .rs-link:hover{text-decoration:underline}
#vr .rs-row{padding:5px 0;border-top:1px solid #e8edef;min-width:0}
#vr .rs-row:first-of-type{border-top:0}
#vr .rs-line{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
#vr .rs-sub{display:block;color:#536878;font-size:11px;margin-top:2px}
#vr .rs-empty{color:#536878;font-size:12px}
#vr .rs-allergy{border-color:#edc8cc;background:#fff9f9}
#vr .rs-count{font-size:12px;color:#536878;margin-bottom:4px}
#vr .rs-danger{color:#a52936;font-weight:650}
#vr .rs-exams{grid-column:span 2}
#vr .rs-table{width:100%;table-layout:fixed;border-collapse:collapse;font-size:12px}
#vr .rs-table th{font-size:11px;text-align:left;color:#536878;font-weight:600;padding:4px 3px}
#vr .rs-table td{padding:5px 3px;vertical-align:middle;border-top:1px solid #e8edef}
#vr .rs-status{display:inline-block;border-radius:6px;padding:3px 6px;background:#eef5f3;color:#065f46;font-size:11px;max-width:100%}
#vr .rs-foot{font-size:11px;color:#536878;margin-top:5px}
#vr .rs-history .rs-row{padding:6px 0}
@media(max-height:800px) and (min-width:1000px){
 #vr.vr-compact-summary .vr-id{padding:8px 12px}
 #vr .rs-wrap{padding:8px}
 #vr .rs-grid{gap:7px}
 #vr .rs-card{padding:7px 9px}
 #vr .rs-head{margin-bottom:4px}
 #vr .rs-row,#vr .rs-table td{padding-top:3px;padding-bottom:3px}
 #vr .rs-extra{display:none}
}
@media(max-width:1100px){#vr .rs-grid{grid-template-columns:repeat(2,minmax(0,1fr))}#vr .rs-history{grid-column:span 2;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}
@media(max-width:680px){#vr .rs-grid{grid-template-columns:1fr}#vr .rs-exams,#vr .rs-history{grid-column:span 1}#vr .rs-history{display:block}#vr .rs-table{font-size:11px}}
</style>
<div class="rs-wrap" aria-label="Resumo clínico da unidade">
 <div class="rs-grid">
  @if($canProblems && $conditionsScope)
   <section class="rs-card">
    <div class="rs-head"><h2>Problemas ativos ({{ $problemCount }})</h2><a href="{{ $tabUrl('conditions') }}">Ver todos</a></div>
    @forelse($problems as $problem)
     <div class="rs-row @if(!$loop->first) rs-extra @endif">
      <b class="rs-line" title="{{ $problem->label }}">{{ $problem->label }}</b>
      <span class="rs-sub">{{ $conditionsService::LABELS['status'][$problem->status] ?? $problem->status }} @if($problem->onset_date) · {{ $date($problem->onset_date) }} @endif</span>
     </div>
    @empty <p class="rs-empty">Nenhum problema ativo registrado.</p> @endforelse
   </section>
  @endif
  @if(($canStructuredAllergies && $conditionsScope) || $canAllergies)
   <section class="rs-card @if($activeStructuredAllergies->isNotEmpty() || $alerts->isNotEmpty()) rs-allergy @endif">
    <div class="rs-head"><h2>Alergias ({{ $activeStructuredAllergies->count() }} ativas)</h2>
      <a href="{{ $tabUrl(isset($visible['conditions'])?'conditions':'nursing') }}">Ver registros</a>
    </div>
    @if($canStructuredAllergies && $conditionsScope)
     @forelse($activeStructuredAllergies->take(2) as $allergy)
      <div class="rs-row @if(!$loop->first) rs-extra @endif">
       <b class="rs-line rs-danger" title="{{ $allergy->label }}">{{ $allergy->label }}</b>
       <span class="rs-sub">{{ $conditionsService::LABELS['severity'][$allergy->severity] ?? 'Não informada' }} · {{ $conditionsService::LABELS['verification'][$allergy->verification] ?? 'Não informada' }}</span>
      </div>
     @empty
      <p class="rs-empty">{{ $conditionsService::LABELS['review'][$allergyReview?->status] ?? 'Ainda não avaliado' }}</p>
     @endforelse
    @else
     <p class="rs-empty">Avaliação estruturada indisponível para este perfil.</p>
    @endif
    @if($alerts->isNotEmpty())<p class="rs-danger rs-line">Há relatos de alergia no acolhimento.</p>@endif
   </section>
  @endif
  @if(isset($visible['prescriptions']))
   <section class="rs-card">
    <div class="rs-head"><h2>Prescrições recentes</h2><a href="{{ $tabUrl('prescriptions') }}">Histórico</a></div>
    @forelse($prescriptions as $prescription)
     <div class="rs-row @if(!$loop->first) rs-extra @endif">
      <b class="rs-line" title="{{ $prescription->items->pluck('medication_name')->implode(' · ') }}">{{ $prescription->items->pluck('medication_name')->implode(' · ') ?: 'Prescrição' }}</b>
      <span class="rs-sub">{{ $date($prescription->prescribed_at) }} · {{ $prescription->items->count() }} medicamento(s)</span>
     </div>
    @empty <p class="rs-empty">Nenhuma prescrição registrada.</p> @endforelse
   </section>
  @endif
  @if(isset($visible['exams']))
   <section class="rs-card rs-exams">
    <div class="rs-head"><h2>Exames solicitados ({{ $examCount }})</h2><a href="{{ $tabUrl('exams') }}">Ver todos</a></div>
    @if($examRows->isEmpty())
     <p class="rs-empty">Nenhum exame solicitado nesta unidade.</p>
    @else
     <table class="rs-table">
      <thead><tr><th style="width:40%">Exame / solicitante</th><th style="width:25%">Solicitação</th><th style="width:22%">Situação</th><th style="width:13%">Resultado</th></tr></thead>
      <tbody>
       @foreach($examRows as $exam)
        <tr @if($loop->index===2) class="rs-extra" @endif>
         <td><b class="rs-line" title="{{ $exam->exam_name }}">{{ $exam->exam_name }}</b><span class="rs-sub rs-line" title="{{ $exam->professional_name }}">{{ $exam->professional_name }}</span></td>
         <td>{{ $date($exam->requested_at) }}</td>
         <td><span class="rs-status rs-line" title="{{ $examStatus($exam->status) }}">{{ $examStatus($exam->status) }}</span></td>
         <td>—</td>
        </tr>
       @endforeach
      </tbody>
     </table>
    @endif
    <p class="rs-foot">Resultados e datas de realização/liberação ainda não integrados.</p>
   </section>
  @endif
  @if(isset($visible['encounters']) || isset($visible['evolutions']))
   <section class="rs-card rs-history">
    @if(isset($visible['encounters']))
     <div>
      <div class="rs-head"><h2>Último atendimento</h2><a href="{{ $tabUrl('encounters') }}">Histórico</a></div>
      @if($lastVisit)
       <b class="rs-line">{{ $date($lastVisit->started_at) }} · {{ ['in_progress'=>'Em atendimento','completed'=>'Finalizado','cancelled'=>'Cancelado'][$lastVisit->status] ?? $lastVisit->status }}</b>
       <span class="rs-sub rs-line">{{ $lastVisit->professional?->name }} @if($lastVisit->specialty) · {{ $lastVisit->specialty->name }} @endif</span>
      @else <p class="rs-empty">Nenhum atendimento registrado.</p> @endif
     </div>
    @endif
    @if(isset($visible['evolutions']))
     <div class="rs-row">
      <div class="rs-head"><h2>Última evolução</h2><a href="{{ $tabUrl('evolutions') }}">Histórico</a></div>
      @if($lastEvolution)
       <b class="rs-line">{{ $date($lastEvolution->recorded_at) }} · {{ ['medical'=>'Médica','nursing'=>'Enfermagem'][$lastEvolution->evolution_type] ?? $lastEvolution->evolution_type }}</b>
       <span class="rs-sub rs-line">{{ $lastEvolution->professional?->name }}</span>
      @else <p class="rs-empty">Nenhuma evolução registrada.</p> @endif
     </div>
    @endif
   </section>
  @endif
 </div>
</div>
