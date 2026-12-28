@php
    // Panorama: consulta, sem alterar registros clínicos.
    // Mantém as permissões individuais e exige o mesmo contexto das abas detalhadas.
    $panoramaScope = $conditionsService::scope($patient, $actor);
    $panoramaAllowed = $panoramaScope
        && (int) $panoramaScope->network_id === (int) $context->network_id
        && (int) $panoramaScope->unit_id === (int) $context->unit_id;
    $tabUrl = fn($tab) => route('patients.show', ['patient'=>$patient->id, 'tab'=>$tab]);
    $date = fn($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';
    $problemCount = 0;
    $problems = collect();
    $lastEvolution = null;
    $previousVisit = null;
    $movements = collect();
    $panCurrent = null;
    $vitals = [
        ['Pressão arterial','blood_pressure','mmHg'],
        ['FC','heart_rate','bpm'],
        ['FR','respiratory_rate','rpm'],
        ['Temperatura','temperature','°C'],
        ['SpO₂','oxygen_saturation','%'],
        ['Peso','weight','kg'],
        ['Altura','height',''],
        ['Glicemia','blood_glucose',''],
        ['Dor','pain_scale',''],
    ];
    $value = static function ($raw) {
        if ($raw === null || trim((string)$raw) === '') return '—';
        return (string)$raw;
    };
    if ($panoramaAllowed) {
        $panCurrent = $current;
        if ($canProblems && $conditionsScope) {
            $q = $conditionsService::entries($patient, $conditionsScope)
                ->where('kind','problem')->whereIn('status',['active','monitoring']);
            $problemCount = (clone $q)->count();
            $problems = $q->orderByDesc('updated_at')->orderByDesc('id')->limit(3)->get();
        }
        if (isset($visible['journey'])) {
            // A coleção vem do controller, já limitada ao paciente, à rede e à unidade.
            // Não confundir a consulta em andamento com o histórico anterior.
            $previousVisit = $medicalEncounters->first(fn($row) => $row->status === 'completed'
                && (!$panCurrent || (int)$row->appointment_id !== (int)$panCurrent->id));
            $movementQuery = \Illuminate\Support\Facades\DB::table('patient_movements')
                ->where('patient_id',$patient->id)->where('network_id',$panoramaScope->network_id)
                ->where('unit_id',$panoramaScope->unit_id);
            $movements = $movementQuery
                ->when($panCurrent, fn($q) => $q->where('appointment_id',$panCurrent->id))
                ->orderByDesc('entered_at')->orderByDesc('id')->limit(3)->get();
        }
        if (isset($visible['evolutions'])) {
            $lastEvolution = \App\Models\ClinicalEvolution::query()
                ->where('patient_id',$patient->id)->where('network_id',$context->network_id)
                ->where('unit_id',$context->unit_id)->with('professional')
                ->orderByDesc('recorded_at')->orderByDesc('id')->first();
        }
    }
@endphp
<style>







#vr .pn-root{padding:10px;container-type:inline-size;color:#172b3a;font-size:13px;line-height:1.35}
#vr .pn-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;align-items:stretch}
#vr .pn-card{min-width:0;border:1px solid #dce5e7;border-radius:9px;background:#fff;padding:9px 11px;overflow-wrap:anywhere}
#vr .pn-head{display:flex;gap:6px;align-items:baseline;justify-content:space-between;margin-bottom:6px;flex-wrap:wrap}
#vr .pn-head h2{font-size:13px;font-weight:650;line-height:1.3;color:#172b3a;margin:0}
#vr .pn-head a{font-size:11px;color:#047857;font-weight:650;text-decoration:none}
#vr .pn-head a:hover{text-decoration:underline}
#vr .pn-head a:focus-visible{outline:2px solid #047857;outline-offset:2px}
#vr .pn-row{padding:4px 0;border-top:1px solid #e9eef0}
#vr .pn-row:first-of-type{border-top:0}
#vr .pn-row b{font-size:12px;display:block}
#vr .pn-meta{font-size:11px;color:#536878;line-height:1.4;display:block}
#vr .pn-empty{margin:2px 0;color:#536878;font-size:12px}
#vr .pn-danger{color:#9f2433;font-weight:650}
#vr .pn-alert{background:#fff8f8;border-color:#e9b9bf}
#vr .pn-state{display:inline-block;background:#e8f6ef;color:#065f46;border-radius:5px;font-size:11px;font-weight:650;padding:3px 6px}
#vr .pn-vitals{grid-column:1/-1}
#vr .pn-measures{display:grid;grid-template-columns:repeat(9,minmax(0,1fr));gap:5px}
#vr .pn-measure{min-width:0;background:#f4f8f7;border:1px solid #e5eeeb;border-radius:6px;padding:5px 4px;text-align:center}
#vr .pn-measure span{display:block;font-size:11px;color:#536878;line-height:1.25}
#vr .pn-measure strong{display:block;color:#065f46;font-size:17px;font-weight:650;line-height:1.3;margin:2px 0;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
#vr .pn-measure .pn-unset{color:#64748b}
#vr .pn-footer{margin-top:4px;font-size:11px;color:#536878}
#vr .pn-legacy{margin:5px 0 0;padding-top:4px;border-top:1px solid #edc8cc;white-space:pre-wrap}
#vr .pn-review{margin-top:4px;font-size:11px;color:#536878}
#vr .pn-move{display:flex;align-items:baseline;gap:7px;padding:3px 0;border-top:1px solid #e9eef0;font-size:12px}
#vr .pn-move:first-of-type{border-top:0}
#vr .pn-move time{color:#536878;font-size:11px;flex:0 0 auto}
#vr .pn-move div{min-width:0}
@container (max-width:850px){#vr .pn-grid{grid-template-columns:repeat(2,minmax(0,1fr))}#vr .pn-measures{grid-template-columns:repeat(5,minmax(0,1fr))}}
@container (max-width:540px){#vr .pn-grid{grid-template-columns:1fr}#vr .pn-measures{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-height:800px){#vr .pn-root{padding:7px}#vr .pn-grid{gap:6px}#vr .pn-card{padding:7px 9px}#vr .pn-head{margin-bottom:4px}#vr .pn-row{padding:3px 0}}

</style>
<div class="pn-root" aria-label="Panorama do paciente na unidade ativa">
@if(!$panoramaAllowed)
    <p class="pn-empty">Selecione um contexto válido e autorizado para consultar o Panorama deste paciente.</p>
@else
<div class="pn-grid">
    @if(($canStructuredAllergies && $conditionsScope) || $canAllergies)
    <section class="pn-card @if(($canStructuredAllergies && $activeStructuredAllergies->isNotEmpty()) || ($canAllergies && $alerts->isNotEmpty())) pn-alert @endif">
        <div class="pn-head">
            <h2>Alergias @if($canStructuredAllergies) ({{ $activeStructuredAllergies->count() }} ativas) @endif</h2>
            @if($canStructuredAllergies && isset($visible['conditions']))
                <a href="{{ $tabUrl('conditions') }}">Ver registros</a>
            @elseif($canAllergies && isset($visible['nursing']))
                <a href="{{ $tabUrl('nursing') }}">Ver acolhimento</a>
            @endif
        </div>
        @if($canStructuredAllergies && $conditionsScope)
            @forelse($activeStructuredAllergies as $allergy)
                <div class="pn-row">
                    <b class="pn-danger">{{ $allergy->label }}</b>
                    <span class="pn-meta">{{ $conditionsService::LABELS['severity'][$allergy->severity] ?? 'Gravidade não informada' }} · {{ $conditionsService::LABELS['verification'][$allergy->verification] ?? 'Verificação não informada' }}</span>
                </div>
            @empty
                <p class="pn-empty">{{ $conditionsService::LABELS['review'][$allergyReview?->status] ?? 'Ainda não avaliado' }}</p>
            @endforelse
            @if($activeStructuredAllergies->isNotEmpty() && $allergyReview)
                <p class="pn-review">Avaliação registrada em {{ $date($allergyReview->created_at) }}</p>
            @endif
        @else
            <p class="pn-empty">Avaliação estruturada indisponível para este perfil.</p>
        @endif
        @if($canAllergies && $alerts->isNotEmpty())
            <p class="pn-legacy pn-danger">Há relato de alergia no acolhimento.</p>
            @if(isset($visible['nursing']))
                <a href="{{ $tabUrl('nursing') }}" class="pn-meta">Consultar registro de {{ $date($alerts->first()->created_at) }}</a>
            @endif
        @endif
    </section>
    @endif

    @if($canProblems && $conditionsScope)
    <section class="pn-card">
        <div class="pn-head"><h2>Problemas ativos ({{ $problemCount }})</h2><a href="{{ $tabUrl('conditions') }}">Ver todos</a></div>
        @forelse($problems as $problem)
            <div class="pn-row"><b>{{ $problem->label }}</b><span class="pn-meta">{{ $conditionsService::LABELS['status'][$problem->status] ?? $problem->status }}@if($problem->code) · {{ $problem->code }}@endif</span></div>
        @empty
            <p class="pn-empty">Nenhum problema ativo registrado.</p>
        @endforelse
        @if($problemCount > $problems->count())
            <p class="pn-footer">+ {{ $problemCount - $problems->count() }} no histórico de problemas.</p>
        @endif
    </section>
    @endif

    <section class="pn-card">
        <div class="pn-head"><h2>Atendimento atual</h2></div>
        @if($panCurrent)
            <span class="pn-state">Em atendimento</span>
            <div class="pn-row">
                <b>{{ $panCurrent->professional?->name ?? 'Profissional não informado' }}</b>
                <span class="pn-meta">{{ $panCurrent->schedule?->specialtyRelation?->name ?? $panCurrent->schedule?->specialty ?? 'Especialidade não informada' }}</span>
                <span class="pn-meta">{{ $panCurrent->schedule?->serviceLocation?->name ?? $panCurrent->schedule?->room ?? 'Local não informado' }}</span>
                <span class="pn-meta">Agenda: {{ $date($panCurrent->starts_at) }}</span>
            </div>
        @else
            <p class="pn-empty">Nenhum atendimento em andamento nesta unidade.</p>
        @endif
    </section>

    @if($canNursing && isset($visible['nursing']))
    <section class="pn-card pn-vitals">
        <div class="pn-head">
            <h2>Parâmetros clínicos <span class="pn-meta" style="display:inline;font-weight:400">· @if($latest) {{ $date($latest->created_at) }} @else sem acolhimento registrado @endif</span></h2>
            <a href="{{ $tabUrl('nursing') }}">Ver acolhimento</a>
        </div>
        <div class="pn-measures">
                @foreach($vitals as [$label,$field,$unit])
                    @php($displayValue = $value($latest?->{$field}))
                    <div class="pn-measure">
                        <span>{{ $label }}</span>
                        <strong @if($displayValue==='—') class="pn-unset" @endif>{{ $displayValue }}</strong>
                        <span>{{ $displayValue==='—' ? 'Não informado' : $unit }}</span>
                    </div>
                @endforeach
            </div>
        @if($latest)
            <div class="pn-footer">
                Registro do último acolhimento nesta unidade.
                @if($panCurrent)
                    {{ (int)$latest->appointment_id === (int)$panCurrent->id ? 'Vinculado ao atendimento atual.' : 'Acolhimento anterior ou não vinculado ao atendimento atual.' }}
                @endif
            </div>
        @endif
    </section>
    @endif

    @if(isset($visible['journey']))
    <section class="pn-card">
        <div class="pn-head"><h2>Última consulta finalizada</h2><a href="{{ $tabUrl('journey') }}">Jornada</a></div>
        @if($previousVisit)
            <div class="pn-row"><b>{{ $date($previousVisit->completed_at ?? $previousVisit->started_at) }}</b>
                <span class="pn-meta">{{ $previousVisit->professional?->name ?? 'Profissional não informado' }}</span>
                @if($previousVisit->specialty)<span class="pn-meta">{{ $previousVisit->specialty->name }}</span>@endif
            </div>
            <span class="pn-state">Finalizado</span>
        @else
            <p class="pn-empty">Nenhuma consulta finalizada registrada.</p>
        @endif
    </section>
    @endif

    @if(isset($visible['evolutions']))
    <section class="pn-card">
        <div class="pn-head"><h2>Última evolução</h2><a href="{{ $tabUrl('evolutions') }}">Histórico</a></div>
        @if($lastEvolution)
            <div class="pn-row"><b>{{ ['medical'=>'Médico(a)','nursing'=>'Enfermeiro(a)'][$lastEvolution->evolution_type] ?? ($lastEvolution->evolution_type ?: 'Tipo não informado') }}</b>
                <span class="pn-meta">{{ $date($lastEvolution->recorded_at) }}</span>
                <span class="pn-meta">{{ $lastEvolution->professional?->name ?? 'Profissional não informado' }}</span>
            </div>
        @else
            <p class="pn-empty">Nenhuma evolução registrada.</p>
        @endif
    </section>
    @endif

    @if(isset($visible['journey']))
    <section class="pn-card">
        <div class="pn-head"><h2>{{ $panCurrent ? 'Jornada atual' : 'Movimentações recentes' }}</h2><a href="{{ $tabUrl('journey') }}">Ver todas</a></div>
        @forelse($movements as $movement)
            <div class="pn-move">
                <time>{{ $date($movement->entered_at) }}</time>
                <div><b>{{ $movement->location_name ?: ($movement->stage ?: 'Local não informado') }}</b>
                    <span class="pn-meta">{{ $movement->exited_at ? 'Finalizada' : 'Em andamento' }}</span></div>
            </div>
        @empty
            <p class="pn-empty">Nenhuma movimentação registrada.</p>
        @endforelse
    </section>
    @endif
</div>
@endif
</div>
