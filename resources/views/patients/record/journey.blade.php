@php
    $journey = \App\Services\PatientJourney::data($patient,$actor);
    $filters = $journey['filters'];
    $visits = $journey['visits'];
    $statuses = \App\Services\PatientJourney::STATUSES;
@endphp
<style>
#vr .vj-head{display:flex;align-items:center;gap:14px;margin-bottom:18px} #vr .vj-symbol{display:grid;place-items:center;width:44px;height:44px;background:#e5f5ee;color:#047857;border-radius:12px;flex:none} #vr .vj-count{margin-left:auto;color:#065f46;font-weight:600;font-size:13px}
#vr .vj-filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px;padding:14px;background:#f7faf9;border:1px solid #dce5e7;border-radius:10px;margin:0 0 20px} #vr .vj-filters label{display:grid;gap:5px;font-size:12px;color:#536878;flex:1 1 125px} #vr .vj-filters select,#vr .vj-filters input{border:1px solid #cbdad6;border-radius:7px;padding:8px;background:white;width:100%;min-width:0} #vr .vj-filters button{background:#047857;color:white;border-radius:7px;padding:9px 16px} #vr .vj-filters a{padding:9px;color:#536878}
#vr .vj-row{position:relative;display:grid;grid-template-columns:minmax(140px,1.5fr) repeat(3,minmax(85px,1fr)) minmax(100px,1fr);gap:12px;padding:12px 14px;margin-left:12px;border-left:2px solid #b7d9cd;border-bottom:1px solid #e2e8f0;align-items:center} #vr .vj-row:before{content:'';position:absolute;left:-6px;top:22px;width:10px;height:10px;border-radius:50%;background:#047857;border:2px solid white} #vr .vj-row.vj-open{background:#effaf5} #vr .vj-row small{margin:0;font-size:12px} #vr .vj-status{font-size:12px;color:#065f46;font-weight:600} #vr .vj-day{font-size:13px;color:#536878;font-weight:600;margin:16px 0 6px} #vr .vj-empty{text-align:center;padding:36px 12px;color:#536878} #vr .vj-empty .vj-symbol{margin:0 auto 12px} #vr .vj-pages{display:flex;justify-content:space-between;margin-top:12px;color:#047857} @media(max-width:850px){#vr .vj-row{grid-template-columns:1fr 1fr}}
</style>
<div class="vr-content">
 <div class="vj-head"><span class="vj-symbol" aria-hidden="true">↳</span><div><h2>Jornada do paciente</h2><p class="vr-caption">Histórico de movimentações assistenciais</p></div><span class="vj-count">{{ $visits->total() }} registros</span></div>
 <form class="vj-filters" method="GET" action="{{ route('patients.show',$patient) }}">
  <input type="hidden" name="tab" value="journey">

  <label>De<input type="date" name="journey_from" value="{{ $filters['journey_from']??'' }}"></label>
  <label>Até<input type="date" name="journey_to" value="{{ $filters['journey_to']??'' }}"></label>
  <label>Situação<select name="journey_status"><option value="">Todas</option>@foreach($statuses as $key=>$label)<option value="{{ $key }}" @selected(($filters['journey_status']??'')===$key)>{{ $label }}</option>@endforeach</select></label>
  <button type="submit">Filtrar</button><a href="{{ route('patients.show',['patient'=>$patient,'tab'=>'journey']) }}">Limpar</a>
 </form>
 @php $lastGroup=null; @endphp
 @forelse($visits as $visit)
  @php
   $scope=$journey['scopes'][$visit->unit_id];
   $entry=\Illuminate\Support\Carbon::parse($visit->entered_at);
   $exit=$visit->exited_at ? \Illuminate\Support\Carbon::parse($visit->exited_at) : null;
  @endphp
  @if($loop->first || $lastGroup !== $entry->format('Y-m-d').'|'.$visit->unit_id)
   <div class="vj-day">{{ $entry->format('d/m/Y') }} · {{ $scope->unit_name }} · {{ $scope->network_name }}</div>
  @endif
  @php $lastGroup=$entry->format('Y-m-d').'|'.$visit->unit_id; @endphp
  <article class="vj-row {{ $exit ? '' : 'vj-open' }}">
   <div><b>{{ $visit->location_name ?? 'Setor não registrado' }}</b><small>{{ $visit->stage==='arrival' ? 'Chegada à unidade' : 'Atendimento médico' }}</small></div>
   <div><small>Entrada</small><b>{{ $entry->format('H:i') }}</b></div>
   <div><small>Saída</small><b>{{ $exit?->format('d/m H:i') ?? '—' }}</b></div>
   <div><small>Permanência</small><b>{{ $exit ? (int)$entry->diffInMinutes($exit).' min' : '—' }}</b></div>
   <div class="vj-status">{{ $exit ? 'Finalizado' : 'Em andamento' }}</div>
  </article>
 @empty
  <div class="vj-empty"><span class="vj-symbol" aria-hidden="true">↳</span><b>Nenhuma movimentação encontrada</b><p>Não há passagens registradas para os filtros selecionados.</p></div>
 @endforelse
 @if($visits->hasPages())
 <nav class="vj-pages" aria-label="Paginação da jornada">
  <span>@if($visits->previousPageUrl())<a href="{{ $visits->previousPageUrl() }}">Anterior</a>@endif</span>
  <span>Página {{ $visits->currentPage() }} de {{ $visits->lastPage() }}</span>
  <span>@if($visits->nextPageUrl())<a href="{{ $visits->nextPageUrl() }}">Próxima</a>@endif</span>
 </nav>
 @endif
</div>
