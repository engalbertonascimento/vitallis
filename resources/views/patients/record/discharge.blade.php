@php
    $odService=\App\Services\AppointmentOutcome::class;
    $od=$odService::page($patient,auth()->user());
    $odRow=$od['record'];
    $odEdit=$od['editable'];
    $odCurrent=$od['current'];
    $odLink=fn($id)=>route('patients.show',['patient'=>$patient->id,'tab'=>'discharge','outcome'=>$id,'outcome_page'=>$od['history']->currentPage()]);
    $odDate=fn($value)=>$value?\Illuminate\Support\Carbon::parse($value)->format('d/m/Y · H:i'):'—';
    $odKey=$patient->id.'-'.$od['id'];
    $odRecover=$odEdit && old('outcome_key')===$odKey;
    $odValue=fn($key)=>$odRecover?old($key,$odRow?->{$key}):$odRow?->{$key};
    $odLocked=$odRow && $odRow->status==='final';
@endphp
<style>
#vr #vtOutcome{font-size:13px;line-height:1.45;min-height:0;color:#28404c;grid-template-columns:clamp(210px,19vw,280px) minmax(0,1fr)}
#vtOutcome *{box-sizing:border-box}
#vtOutcome [hidden]{display:none!important}
#vtOutcome h2,#vtOutcome h3,#vtOutcome p{margin:0}
#vtOutcome a{text-decoration:none}
#vtOutcome .od-rail{padding:14px;overflow:auto;max-height:clamp(340px,calc(100dvh - 302px),750px);background:#f6f9fa}
#vtOutcome .od-rail h3{font-size:14px;font-weight:650;margin:0 0 11px}
#vtOutcome .od-entry{display:block;border:1px solid #dce6e7;border-radius:9px;background:white;padding:10px 12px;margin-bottom:8px;color:#3b5461}
#vtOutcome .od-entry:hover,#vtOutcome .od-entry[aria-current]{border-color:#38a187;background:#e9faf4;color:#075d48;box-shadow:inset 3px 0 #059669}
#vtOutcome small{display:block;color:#526977;font-size:12px;overflow-wrap:anywhere}
#vtOutcome .od-nav,#vtOutcome .od-top,#vtOutcome .od-actions{display:flex;justify-content:space-between;flex-wrap:wrap;align-items:center;gap:8px}
#vtOutcome .od-nav a{color:#047857;font-weight:600}
#vtOutcome .od-pane{min-width:0;padding:14px 18px}
#vtOutcome .od-top{margin-bottom:12px}
#vtOutcome h2{font-size:17px;font-weight:650;letter-spacing:-.2px}
#vtOutcome .od-state{font-size:12px;background:#eff4f7;border-radius:15px;color:#405b70;padding:4px 10px}
#vtOutcome .od-final{background:#e3f7ef;color:#08634e}
#vtOutcome .od-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px 15px;max-height:clamp(235px,calc(100dvh - 440px),585px);overflow:auto;padding:3px}
#vtOutcome .od-field{display:flex;flex-direction:column;gap:5px;color:#344f5c;font-weight:600;min-width:0}
#vtOutcome .od-wide{grid-column:1/-1}
#vtOutcome :is(textarea,select,input:not([type=hidden])){width:100%;background:white;min-width:0;padding:8px 10px;border:1px solid #cbd9dc;border-radius:7px;font:inherit;font-weight:400;color:#203d49;line-height:1.45}
#vtOutcome textarea{resize:vertical;min-height:68px}
#vtOutcome :is(textarea[readonly],select:disabled,input[readonly]){background:#f4f7f8;color:#445f6c;opacity:1;-webkit-text-fill-color:#445f6c}
#vtOutcome .od-return{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap}
#vtOutcome .od-return label{flex:1 1 110px}
#vtOutcome .od-actions{border-top:1px solid #dfe8ea;margin-top:13px;padding-top:12px;justify-content:flex-end}
#vtOutcome button{padding:8px 14px;border:1px solid #a6cfc3;color:#08634e;background:white;font:inherit;font-weight:600;border-radius:8px;cursor:pointer}
#vtOutcome button[type=submit][value=final]{background:#047857;color:white;border-color:#047857}
#vtOutcome :focus-visible{outline:2px solid #19a783;outline-offset:1px}
#vtOutcome .od-msg{background:#ecf9f4;color:#075c49;padding:8px 11px;border-radius:7px;margin-bottom:10px}
#vtOutcome .od-warn{background:#fff7e6;color:#774b10}
#vtOutcome .od-empty{padding:30px 14px;color:#526977}
@media(max-width:850px){
#vr #vtOutcome{display:block}
#vtOutcome .od-rail{display:flex;align-items:center;gap:8px;padding:10px;border:0;border-bottom:1px solid #dce6e7}
#vtOutcome .od-entry{flex:0 0 200px;margin:0}
#vtOutcome .od-grid{grid-template-columns:1fr;max-height:48dvh}
#vtOutcome .od-pane{padding:12px}
}
</style>
<div id="vtOutcome" class="va-shell">
 <aside class="va-rail od-rail" aria-label="Histórico de desfechos">
 @if($odCurrent)
    <a class="od-entry" href="{{ $odLink($odCurrent->id) }}" @if($od['id']==$odCurrent->id) aria-current="true" @endif>
        <b>Atendimento atual</b><small>{{ $odDate($odCurrent->starts_at) }}</small>
        <small>{{ ['draft'=>'Rascunho','final'=>'Concluído'][$od['activeRecord']?->status] ?? 'Novo desfecho' }}</small>
    </a>
 @endif
 <h3>Histórico</h3>
 @forelse($od['history'] as $odItem)
    <a class="od-entry" href="{{ $odLink($odItem->aid) }}" @if($od['id']==$odItem->aid) aria-current="true" @endif>
        <b>{{ $odDate($odItem->starts_at) }}</b>
        <small>{{ $odService::DISPOSITIONS[$odItem->disposition] ?? 'Não informado' }}</small>
        <small>{{ $odItem->author }} · {{ $odItem->status==='final'?'Concluído':'Não concluído' }}</small>
    </a>
 @empty
    <small>Nenhum registro anterior.</small>
 @endforelse
 <div class="od-nav">
    @if($od['history']->previousPageUrl())<a href="{{ $od['history']->previousPageUrl() }}">Anterior</a>@endif
    @if($od['history']->nextPageUrl())<a href="{{ $od['history']->nextPageUrl() }}">Próxima</a>@endif
 </div>
 </aside>
 <section class="od-pane">
 @if(session('vt_outcome_saved'))<p role="status" class="od-msg">{{ session('vt_outcome_saved') }}</p>@endif
 @if($od['ambiguous'])<p class="od-msg od-warn">Mais de um atendimento aberto para este paciente e profissional. Confira a lista antes de registrar.</p>@endif
 @if(!$odRow && !$odEdit)
    <h2>Desfecho do atendimento</h2>
    <p class="od-empty">Nenhum desfecho disponível. Para registrar, é preciso ter permissão e ser o profissional responsável por um atendimento em andamento nesta unidade.</p>
 @else
 <div class="od-top">
    <div><h2>Desfecho do atendimento</h2><small>{{ $odDate($odRow?->starts_at ?? $odCurrent?->starts_at) }} · {{ $odRow?->author ?? auth()->user()->name }}</small></div>
    <span class="od-state {{ $odLocked?'od-final':'' }}">{{ $odLocked?'Concluído · Somente leitura':($odEdit?($odRow?'Rascunho':'Em preenchimento'):'Não concluído · Somente leitura') }}</span>
 </div>
 @if($odRecover && $errors->any())
    <div role="alert" class="od-msg od-warn">@foreach($errors->all() as $odError)<p>{{ $odError }}</p>@endforeach</div>
 @endif
 @if($odEdit)
 <form method="post" id="odForm" action="{{ route('patients.discharge.store',['patient'=>$patient->id,'appointment'=>$od['id']]) }}">
    @csrf
    <input type="hidden" name="revision" value="{{ $odRecover?old('revision'):($odRow?->revision ?? 0) }}">
    <input type="hidden" name="outcome_key" value="{{ $odKey }}">
 @endif
 <div class="od-grid">
    <label class="od-field">Desfecho
        <select name="disposition" @disabled(!$odEdit)>
            <option value="">{{ $odEdit?'Selecione o desfecho':'Não informado' }}</option>
            @foreach($odService::DISPOSITIONS as $k=>$v)<option value="{{ $k }}" @selected($odValue('disposition')===$k)>{{ $v }}</option>@endforeach
        </select>
    </label>
    <label class="od-field">Retorno
        <select name="follow_up" id="odFollow" @disabled(!$odEdit)>
            <option value="">{{ $odEdit?'Selecione a orientação':'Não informado' }}</option>
            @foreach($odService::FOLLOW as $k=>$v)<option value="{{ $k }}" @selected($odValue('follow_up')===$k)>{{ $v }}</option>@endforeach
        </select>
    </label>
    <div class="od-return od-wide" id="odInterval" @if($odValue('follow_up')!=='interval') hidden @endif>
        <label class="od-field">Prazo de retorno<input type="number" min="1" max="999" step="1" placeholder="Ex.: 30" name="interval_value" value="{{ $odValue('interval_value') }}" @readonly(!$odEdit)></label>
        <label class="od-field">Unidade de tempo<select name="interval_unit" @disabled(!$odEdit)>
          <option value="">Selecione</option>@foreach($odService::UNITS as $k=>$v)<option value="{{ $k }}" @selected($odValue('interval_unit')===$k)>{{ $v }}</option>@endforeach
        </select></label>
        <small>O prazo não cria agendamento.</small>
    </div>
    @foreach(['conduct'=>['Conduta final','Descreva a conduta definida na consulta.',4000],'instructions'=>['Orientações ao paciente','Registre as orientações fornecidas.',4000],'notes'=>['Observações finais (opcional)','Acrescente informações relevantes ao encerramento.',2000]] as $key=>$field)
        <label class="od-field {{ $key==='notes'?'od-wide':'' }}">{{ $field[0] }}
            <textarea name="{{ $key }}" rows="{{ $key==='notes'?2:3 }}" maxlength="{{ $field[2] }}" placeholder="{{ $odEdit?$field[1]:'Não informado' }}" @readonly(!$odEdit)>{{ $odValue($key) }}</textarea>
        </label>
    @endforeach
 </div>
 @if($odEdit)
    <div class="od-actions">
        <small style="margin-right:auto">Conclua o desfecho antes de finalizar pela lista.</small>
        <button type="submit" name="action" value="draft">Salvar rascunho</button>
        <button type="submit" name="action" value="final">Concluir desfecho</button>
    </div>
 </form>
 <script>
 (()=>{
    const form=document.getElementById('odForm'),follow=document.getElementById('odFollow'),box=document.getElementById('odInterval');
    if(!form)return;
    let dirty=false;
    const refresh=()=>{box.hidden=follow.value!=='interval';box.querySelectorAll('input,select').forEach(el=>el.disabled=box.hidden)};
    follow.addEventListener('change',refresh);refresh();
    form.addEventListener('input',()=>dirty=true);
    let accepted=false,sending=false;
    window.VtChart.dirty=()=>dirty;
    window.addEventListener('pageshow',()=>sending=false);
    window.addEventListener('beforeunload',e=>{if(dirty&&!window.VtChart.leaving){e.preventDefault();e.returnValue=''}});
    form.addEventListener('submit',async e=>{
        if(sending){e.preventDefault();return}
        if(e.submitter?.value==='final'){
            for(const name of ['disposition','follow_up','conduct',...(box.hidden?[]:['interval_value','interval_unit'])]){
                const el=form.elements.namedItem(name);
                if(!el.value.trim()){e.preventDefault();el.setCustomValidity('Preencha este campo para concluir.');el.reportValidity();el.setCustomValidity('');return}
            }
            if(!accepted){
                e.preventDefault();
                const finish=e.submitter;
                if(await window.VtChart.ask('Concluir desfecho?', 'O registro ficará somente para leitura. O atendimento continuará aberto na Lista de atendimento.', 'Concluir desfecho')){
                    accepted=true;
                    try{form.requestSubmit(finish)}finally{accepted=false}
                }
                return;
            }
        }
        sending=true;dirty=false;
        window.VtChart.notify(e.submitter?.value==='final'?'Concluindo desfecho…':'Salvando rascunho…','info');
    });
 })();
 </script>
 @else
    <small style="margin-top:12px">{{ $odLocked?'Concluído em '.$odDate($odRow->finalized_at):'Rascunho não concluído. Atendimento indisponível para edição.' }}</small>
 @endif
 @endif
 </section>
</div>
