@php
    $labels = $conditionsService::LABELS;
    $groups = [];
    if ($canProblems) $groups['problem'] = ['Problemas de saúde','Registrar problema','Nenhum problema registrado nesta unidade.'];
    if ($canStructuredAllergies) $groups['allergy'] = ['Alergias','Registrar alergia','Nenhuma alergia estruturada registrada nesta unidade.'];
    $fieldLabels = ['label'=>'Nome','code'=>'CID-10','category'=>'Tipo','reaction'=>'Reação','severity'=>'Gravidade',
      'verification'=>'Confirmação','status'=>'Situação','onset_date'=>'Início','notes'=>'Observações'];
    $present = static fn($field,$value) => $value===null || $value==='' ? 'Não informado' : ($labels[$field][$value] ?? $value);
@endphp
<style>
#vr .pc-root{padding:24px}
#vr .pc-top{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
#vr .pc-root h2{font-size:20px;font-weight:700;color:#142d39}
#vr .pc-root h3{font-size:17px;color:#143545;margin:0}
#vr .pc-muted{font-size:13px;color:#526675;line-height:1.5}
#vr .pc-jump{display:flex;gap:8px;flex-wrap:wrap}
#vr .pc-jump a{padding:8px 13px;border-radius:8px;color:#086548;background:#eef7f4;font-weight:600}
#vr .pc-section{margin-top:20px;padding:20px;border:1px solid #dce5e7;border-radius:12px;scroll-margin-top:20px}
#vr .pc-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
#vr .pc-panel{border:1px solid #d7e6e2;border-radius:10px;background:#f8fbfa;padding:14px;margin:12px 0}
#vr .pc-panel>summary,#vr .pc-detail>summary{cursor:pointer;font-weight:600;color:#065f46;padding:6px 0}
#vr .pc-form{padding:10px 0 0}
#vr .pc-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
#vr .pc-fields label,#vr .pc-form>label{display:block;color:#253e4d;font-weight:600;font-size:13px}
#vr .pc-fields input,#vr .pc-fields select,#vr .pc-fields textarea,#vr .pc-form>label textarea{display:block;width:100%;min-width:0;border:1px solid #cbd5df;border-radius:8px;padding:10px 12px;background:white;font-weight:400;color:#172b3a;margin-top:5px}
#vr .pc-wide{grid-column:1/-1}
#vr .pc-button{display:inline-block;border:0;background:#047857;color:white;border-radius:8px;padding:10px 15px;font:inherit;font-weight:650;cursor:pointer;margin-top:10px}
#vr .pc-danger{color:#a52235;background:#fff1f2;border:1px solid #f5cbd1}
#vr .pc-empty{padding:18px;background:#f8fafb;border-radius:9px;color:#526675}
#vr .pc-record{border:1px solid #dce5e7;border-radius:10px;padding:14px;margin-top:10px}
#vr .pc-record-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap}
#vr .pc-record dl{display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:12px;margin-top:12px}
#vr .pc-record dt{font-size:12px;color:#526675}
#vr .pc-record dd{margin:3px 0 0;white-space:pre-wrap;overflow-wrap:anywhere}
#vr .pc-pill{font-size:12px;font-weight:650;background:#e8f5ed;color:#126046;padding:5px 10px;border-radius:20px}
#vr .pc-pill-inactive,#vr .pc-pill-resolved{background:#edf1f4;color:#516575}
#vr .pc-pill-alert{background:#fff1dc;color:#8a490c}
#vr .pc-detail{border-top:1px solid #e5ecee;margin-top:12px;padding-top:7px}
#vr .pc-event{margin:10px 0;padding:10px;border-left:3px solid #cbdcd6;background:#f8fafb;white-space:normal}
#vr .pc-event p{white-space:pre-wrap;overflow-wrap:anywhere}
#vr .pc-error{border:1px solid #f1b9bd;color:#9b2432;background:#fff3f3;padding:12px;border-radius:8px;margin-top:14px}
#vr .pc-success{color:#126046;background:#e5f7ed;padding:12px;border-radius:8px;margin-top:14px}
@media(max-width:650px){#vr .pc-root{padding:12px}#vr .pc-section{padding:12px}#vr .pc-fields{grid-template-columns:1fr}}

#vr .pc-root{padding:12px;display:flex;flex-direction:column;height:var(--pc-height,560px);min-height:310px;overflow:hidden}
#vr .pc-top{gap:6px;margin-bottom:6px;flex:none}#vr .pc-root h2{font-size:19px}#vr .pc-root h3{font-size:15px}
#vr .pc-jump button{padding:7px 12px;border:1px solid #dce5e7;border-radius:8px;background:#f2f6f7;color:#415768;font-weight:600;font-size:13px}#vr .pc-jump button[aria-selected=true]{background:#047857;color:white}
#vr .pc-section{margin:0;padding:10px;min-height:0;overflow:auto;flex:1;scrollbar-width:thin}#vr .pc-heading{margin-bottom:6px}#vr .pc-panel{padding:8px;margin:6px 0}#vr .pc-fields{gap:6px 12px}#vr .pc-fields :is(input,select,textarea){padding:6px 9px;margin-top:3px;box-sizing:border-box}#vr .pc-record{margin:0;padding:10px}#vr .pc-detail{margin-top:6px;padding-top:4px}#vr .pc-workspace{min-height:0;grid-template-columns:clamp(210px,20vw,295px) minmax(0,1fr);gap:8px;margin-top:8px}#vr .pc-records{min-width:0}#vr .pc-readonly{border:0;padding:0;margin:8px 0;min-width:0}#vr .pc-readonly :is(input,select,textarea){opacity:1;color:#536678;-webkit-text-fill-color:#536678}#vr .pc-root [hidden]{display:none!important}
</style>
<div class="pc-root" id="pc-root">
    <div class="pc-top">
        <div>
            <h2>Problemas e alergias</h2>
            <p class="pc-muted">Registros clínicos da unidade ativa. Correções permanecem no histórico.</p>
        </div>
        @if($conditionsScope)
            <nav class="pc-jump" role="tablist" aria-label="Seções">
                @foreach($groups as $kind=>$group)<button type="button" role="tab" aria-controls="pc-{{ $kind }}" aria-selected="false">{{ $group[0] }}</button>@endforeach
            </nav>
        @endif
    </div>
    @if(session('success'))<div class="pc-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="pc-error" role="alert">
            <b>Não foi possível salvar o registro.</b>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if(!$conditionsScope)
        <p class="pc-empty">Selecione uma unidade autorizada para consultar os registros.</p>
    @else
        @foreach($groups as $kind=>$group)
            @php
                $items = $conditionsService::entries($patient,$conditionsScope)
                    ->where('kind',$kind)->orderByRaw("CASE WHEN status IN ('active','monitoring') THEN 0 ELSE 1 END")
                    ->orderByDesc('id')->get();
                $events = $items->isEmpty() ? collect() : \Illuminate\Support\Facades\DB::table('patient_clinical_entry_events as e')
                    ->join('users as u','u.id','=','e.actor_user_id')->join('roles as r','r.id','=','e.actor_role_id')
                    ->whereIn('e.entry_id',$items->pluck('id'))->orderByDesc('e.id')
                    ->get(['e.*','u.name as actor_name','r.name as role_name'])->groupBy('entry_id');
                $canAdd = $conditionsService::canWrite($patient,$actor,$conditionsScope,$kind,'create');
                $canUpdate = $conditionsService::canWrite($patient,$actor,$conditionsScope,$kind,'update');
                $canInactivate = $conditionsService::canWrite($patient,$actor,$conditionsScope,$kind,'inactivate');
            @endphp
            <section class="pc-section" role="tabpanel" id="pc-{{ $kind }}">
                <div class="pc-heading"><h3>{{ $group[0] }}</h3><span class="pc-muted">{{ $items->whereIn('status',['active','monitoring'])->count() }} ativo(s) ou em acompanhamento</span></div>
                @if($kind==='allergy')
                    <div class="pc-panel">
                        <b>Situação da avaliação de alergias</b>
                        <p>{{ $activeStructuredAllergies->isNotEmpty() ? 'Há alergias ativas registradas' : ($labels['review'][$allergyReview?->status] ?? 'Ainda não avaliado') }}</p>
                        @if($allergyReview)<p class="pc-muted">Última avaliação ou alteração: {{ \Illuminate\Support\Carbon::parse($allergyReview->created_at)->format('d/m/Y H:i') }}</p>@endif
                        @if($alerts->isNotEmpty())<p class="pc-muted">Existem relatos textuais do acolhimento. Confira-os separadamente; eles não são convertidos em alergias confirmadas.</p>@endif
                        @if($canAdd)
                            <details class="pc-detail" @if(old('_conditions_form')==='review') open @endif>
                                <summary>Registrar situação da avaliação</summary>
                                <form class="pc-form" method="POST" action="{{ route('patients.conditions.review',$patient) }}">
                                    @csrf
                                    <input type="hidden" name="_conditions_form" value="review">
                                    <div class="pc-fields">
                                        <label>Situação *
                                            <select name="status" required>
                                                <option value="not_assessed" @selected(old('status')==='not_assessed')>Ainda não avaliado</option>
                                                <option value="none_known" @disabled($activeStructuredAllergies->isNotEmpty()) @selected(old('status')==='none_known')>Sem alergias conhecidas</option>
                                            </select>
                                        </label>
                                        <label class="pc-wide">Justificativa da avaliação *<textarea name="notes" required minlength="3" maxlength="2000" rows="2">{{ old('_conditions_form')==='review' ? old('notes') : '' }}</textarea></label>
                                    </div>
                                    <button class="pc-button" type="submit">Salvar avaliação</button>
                                </form>
                            </details>
                        @endif
                        @php
                            $reviews = $conditionsService::reviews($patient,$conditionsScope)->join('users','users.id','=','patient_allergy_reviews.actor_user_id')
                                ->orderByDesc('patient_allergy_reviews.id')->get(['patient_allergy_reviews.*','users.name as actor_name']);
                        @endphp
                        @if($reviews->isNotEmpty())
                            <details class="pc-detail">
                                <summary>Histórico de avaliações ({{ $reviews->count() }})</summary>
                                @foreach($reviews as $review)
                                    <div class="pc-event"><b>{{ $labels['review'][$review->status] ?? $review->status }}</b>
                                        <small>{{ \Illuminate\Support\Carbon::parse($review->created_at)->format('d/m/Y H:i') }} · {{ $review->actor_name }}</small>
                                        <p>{{ $review->notes }}</p>
                                    </div>
                                @endforeach
                            </details>
                        @endif
                    </div>
                @endif
                @if($canAdd)
                    <details class="pc-panel" @if(old('_conditions_form')==='new-'.$kind) open @endif>
                        <summary>+ {{ $group[1] }}</summary>
                        <form class="pc-form" method="POST" action="{{ route('patients.conditions.store',['patient'=>$patient,'kind'=>$kind]) }}">
                            @csrf
                            @include('patients.record._condition_fields',['item'=>null,'formKey'=>'new-'.$kind])
                            <button class="pc-button" type="submit">Salvar registro</button>
                        </form>
                    </details>
                @else
                    <p class="pc-muted">Registro disponível somente conforme a permissão e o contexto do profissional.</p>
                @endif
                <div class="pc-workspace va-shell">
                    <aside class="va-rail"><div class="va-controls"><h3>Registros <span>{{ $items->count() }}</span></h3></div><div class="va-list">
                    @foreach($items as $entry)
                        <button type="button" data-record="pc-entry-{{ $entry->id }}" aria-pressed="false"><b>{{ $entry->label }}</b><small>{{ $labels['status'][$entry->status] ?? $entry->status }}</small></button>
                    @endforeach
                    </div></aside><div class="pc-records">
                @forelse($items as $item)
                    <article class="pc-record" id="pc-entry-{{ $item->id }}">
                        <div class="pc-record-head">
                            <div>
                                <b>{{ $item->label }}</b>
                                <small>Registrado em {{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</small>
                            </div>
                            <span class="pc-pill pc-pill-{{ $item->status }} {{ $kind==='allergy' && $item->status==='active'?'pc-pill-alert':'' }}">{{ $labels['status'][$item->status] ?? $item->status }}</span>
                        </div>
                        <fieldset disabled class="pc-readonly">
                            @include('patients.record._condition_fields',['formKey'=>'read-'.$item->id,'readOnly'=>true])
                        </fieldset>
                        @if($canUpdate && $item->status!=='inactive')
                            <details class="pc-detail" @if(old('_conditions_form')==='edit-'.$item->id) open @endif>
                                <summary>Atualizar registro</summary>
                                <form class="pc-form" method="POST" action="{{ route('patients.conditions.update',['patient'=>$patient,'kind'=>$kind,'entry'=>$item->id]) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="version" value="{{ $item->version }}">
                                    @include('patients.record._condition_fields',['formKey'=>'edit-'.$item->id])
                                    <label>Justificativa da alteração *<textarea name="reason" required minlength="3" maxlength="2000" rows="2">{{ old('_conditions_form')==='edit-'.$item->id?old('reason'):'' }}</textarea></label>
                                    <button class="pc-button" type="submit">Salvar alteração</button>
                                </form>
                            </details>
                        @endif
                        @if($canInactivate && $item->status!=='inactive')
                            <details class="pc-detail" @if(old('_conditions_form')==='inactive-'.$item->id) open @endif>
                                <summary>Inativar registro</summary>
                                <form class="pc-form" method="POST" action="{{ route('patients.conditions.inactivate',['patient'=>$patient,'kind'=>$kind,'entry'=>$item->id]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="version" value="{{ $item->version }}">
                                    <input type="hidden" name="_conditions_form" value="inactive-{{ $item->id }}">
                                    <label>Motivo clínico da inativação *<textarea name="reason" required minlength="3" maxlength="2000" rows="2">{{ old('_conditions_form')==='inactive-'.$item->id?old('reason'):'' }}</textarea></label>
                                    <p class="pc-muted">O registro ficará inativo, sem exclusão do histórico.</p>
                                    <button class="pc-button pc-danger" type="submit">Confirmar inativação</button>
                                </form>
                            </details>
                        @endif
                        <details class="pc-detail">
                            <summary>Histórico de alterações ({{ $events->get($item->id,collect())->count() }})</summary>
                            @foreach($events->get($item->id,collect()) as $event)
                                @php
                                    $before=json_decode($event->before_data??'{}',true)?:[];
                                    $after=json_decode($event->after_data,true)?:[];
                                @endphp
                                <div class="pc-event">
                                    <b>{{ $labels['action'][$event->action] ?? $event->action }}</b>
                                    <small>{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d/m/Y H:i') }} · {{ $event->actor_name }} · {{ $event->role_name }}</small>
                                    @if($event->reason)<p>Motivo: {{ $event->reason }}</p>@endif
                                    @foreach($fieldLabels as $field=>$title)
                                        @if(array_key_exists($field,$after) && ($before[$field]??null)!==($after[$field]??null))
                                            <p>{{ $title }}: @if($before){{ $present($field,$before[$field]??null) }} → @endif{{ $present($field,$after[$field]) }}</p>
                                        @endif
                                    @endforeach
                                </div>
                            @endforeach
                        </details>
                    </article>
                @empty
                    <p class="pc-empty">{{ $group[2] }}</p>
                @endforelse
                </div></div>
                @if($kind==='allergy' && $canAllergies)
                    <details class="pc-panel">
                        <summary>Relatos anteriores do acolhimento ({{ $alerts->count() }})</summary>
                        <p class="pc-muted">Textos originais, preservados sem alteração. Não representam confirmação automática de alergia.</p>
                        @forelse($alerts as $alert)
                            <div class="pc-event"><b>{{ $alert->created_at->format('d/m/Y H:i') }}</b><p>{{ $alert->allergies }}</p></div>
                        @empty<p class="pc-muted">Nenhum relato registrado.</p>@endforelse
                    </details>
                @endif
            </section>
        @endforeach
    @endif
</div>

<script>
(()=>{const root=document.getElementById('pc-root');if(!root)return;
const tabs=[...root.querySelectorAll('[role=tab]')];
function activate(t){tabs.forEach(x=>{const on=x===t;x.setAttribute('aria-selected',String(on));document.getElementById(x.getAttribute('aria-controls')).hidden=!on;});}
for(const t of tabs)t.addEventListener('click',()=>activate(t));
for(const section of root.querySelectorAll('.pc-section')){const buttons=[...section.querySelectorAll('[data-record]')];function select(b){buttons.forEach(x=>{x.setAttribute('aria-pressed',String(x===b));document.getElementById(x.dataset.record).hidden=x!==b;});}buttons.forEach(b=>b.addEventListener('click',()=>select(b)));select(buttons.find(b=>document.getElementById(b.dataset.record).querySelector('details[open]'))||buttons[0]);}
const opened=root.querySelector('details[open]');const target=opened?.closest('.pc-section')?.id;activate(tabs.find(t=>t.getAttribute('aria-controls')===target)||tabs[0]);
function size(){root.style.setProperty('--pc-height',Math.max(310,Math.floor(innerHeight-Math.max(0,root.getBoundingClientRect().top)-18))+'px');}size();addEventListener('resize',size);requestAnimationFrame(size);
})();
</script>
