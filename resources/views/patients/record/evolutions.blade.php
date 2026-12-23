@php
    $workflow = \App\Services\ClinicalEvolutionWorkflow::class;
    $scope = $workflow::scope(request());
    $validScope = $scope && $context && (int)$context->network_id === $scope['network_id'] && (int)$context->unit_id === $scope['unit_id'];
@endphp
@if(!$validScope)
    <div class="vr-content">Selecione uma rede e unidade autorizadas para consultar as evoluções.</div>
@else
@php
    $types = $workflow::allowedTypes(auth()->user());
    $kind = $workflow::activeType(auth()->user());
    $options = $workflow::OPTIONS;
    $currentEncounter = $medicalEncounters->filter(fn($e) =>
        $e->status === 'in_progress' && (int)$e->patient_id === (int)$patient->id
        && (int)$e->network_id === $scope['network_id'] && (int)$e->unit_id === $scope['unit_id']
        && (int)$e->professional_user_id === (int)auth()->id()
    )->sortByDesc('id')->first();
    $canCreate = $currentEncounter && $kind !== null;
    $draft = $canCreate ? \Illuminate\Support\Facades\DB::table('clinical_evolution_drafts')
        ->where('medical_encounter_id',$currentEncounter->id)->where('professional_user_id',auth()->id())
        ->where('active_slot',1)->first() : null;
    $payload = $draft ? json_decode($draft->payload,true,512,JSON_THROW_ON_ERROR) : [];
    $draftBlocked = $draft && ($payload['evolution_type'] ?? null) !== $kind;
    if ($draftBlocked) {$canCreate=false; $payload=[];}
    $evolutions = \App\Models\ClinicalEvolution::query()->with(['professional','unit'])
        ->where('patient_id',$patient->id)->where('network_id',$scope['network_id'])
        ->where('unit_id',$scope['unit_id'])->orderByDesc('recorded_at')->orderByDesc('id')->get();
    $addenda = $evolutions->isEmpty() ? collect() : \Illuminate\Support\Facades\DB::table('clinical_evolution_addenda as a')
        ->leftJoin('users as u','u.id','=','a.professional_user_id')->whereIn('a.clinical_evolution_id',$evolutions->pluck('id'))
        ->select('a.*','u.name as author_name')->orderBy('a.created_at')->orderBy('a.id')->get()->groupBy('clinical_evolution_id');
    $snapshots = $evolutions->isEmpty() ? collect() : \Illuminate\Support\Facades\DB::table('clinical_evolution_snapshots')
        ->whereIn('clinical_evolution_id',$evolutions->pluck('id'))->pluck('payload','clinical_evolution_id');
    $token = $draft?->token ?? (string)\Illuminate\Support\Str::uuid();
@endphp
<style>
#vr #evolutions-root{height:var(--ev-height,560px);min-height:310px;display:grid;grid-template-columns:clamp(210px,20vw,295px) minmax(0,1fr);color:#172b3a;overflow:hidden}
#vr #evolutions-root .va-rail{display:flex;flex-direction:column;min-height:0;overflow:hidden}
#vr #evolutions-root .va-controls{flex:none;display:block;padding:16px 14px 10px}
#vr #evolutions-root .va-list{display:block;flex:1 1 0;min-height:0;max-height:none;overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain}
#vr #evolutions-root .va-list button{min-width:0;width:100%}
#vr #evolutions-root .ev-main{display:flex;flex-direction:column;min-height:0;min-width:0;overflow:hidden;padding:16px 20px}
#vr #evolutions-root :is(#ev-editor,.ev-reading,#ev-form){display:flex;flex:1 1 0;flex-direction:column;min-height:0;min-width:0}
#vr #evolutions-root .ev-bar{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;flex:none;margin-bottom:8px}
#vr #evolutions-root h2{font-size:19px;font-weight:650}
#vr #evolutions-root .ev-badges{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
#vr #evolutions-root .ev-badge{padding:4px 9px;border-radius:20px;font-size:12px;font-weight:650;white-space:nowrap}
#vr #evolutions-root .ev-kind{color:#405667;background:#edf2f5}
#vr #evolutions-root .ev-draft-label{color:#85520d;background:#fff3d6}
#vr #evolutions-root .ev-done-label{color:#08634e;background:#dcf5ec}
#vr #evolutions-root .ev-label{display:block;font-size:12px;font-weight:600;color:#415768;margin:8px 0 5px}
#vr #evolutions-root :is(select,textarea){display:block;box-sizing:border-box;width:100%;background:white;border:1px solid #cddbdc;border-radius:8px;padding:9px 11px;font-size:13px;color:#172b3a}
#vr #evolutions-root textarea{resize:vertical;min-height:78px}
#vr #evolutions-root :is(button,select,input,textarea):focus-visible{outline:2px solid #059669;outline-offset:2px}
#vr #evolutions-root .ev-btn{border:1px solid #cddbdc;border-radius:8px;background:white;color:#23483d;padding:9px 13px;font-weight:600;font-size:13px;cursor:pointer;text-align:center}
#vr #evolutions-root .ev-btn-primary{background:#047857;color:white;border-color:#047857}
#vr #evolutions-root button:disabled{opacity:.55;cursor:not-allowed}
#vr #evolutions-root .ev-tablist{flex:none;display:flex;align-items:center;gap:6px;overflow-x:auto;padding:4px 0 8px;margin:4px 0 5px;border-bottom:1px solid #dce5e7;scrollbar-width:thin}
#vr #evolutions-root .ev-tab{flex:0 0 auto;font-size:13px;font-weight:600;padding:9px 12px;background:#f2f6f7;border:1px solid #dce5e7;border-radius:8px;color:#415768;cursor:pointer;white-space:nowrap}
#vr #evolutions-root .ev-tab[aria-selected=true]{color:#fff;border-color:#047857;background:#047857}
#vr #evolutions-root .ev-tab:hover:not([aria-selected=true]){background:#e8f5ef;color:#065f46}
#vr #evolutions-root .ev-fields-scroll{flex:1 1 0;min-height:0;overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;scrollbar-width:thin;padding:0 5px 5px 0}
#vr #evolutions-root .ev-card{border:1px solid #dce5e7;border-radius:10px;padding:14px;margin:8px 0;background:white;min-width:0}
#vr #evolutions-root .ev-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 16px}
#vr #evolutions-root .ev-checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,165px),1fr));gap:8px;margin:8px 0 12px}
#vr #evolutions-root .ev-checks label{display:flex;align-items:flex-start;gap:7px;font-size:13px}
#vr #evolutions-root .ev-checks input{accent-color:#047857;margin-top:3px}
#vr #evolutions-root .ev-status{font-size:12px;color:#536878;margin-top:7px;overflow-wrap:anywhere}
#vr #evolutions-root .ev-status[data-error=true]{color:#a12231}
#vr #evolutions-root .ev-status[data-saved=true]{color:#047857}
#vr #evolutions-root .ev-footer{flex:none;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;border-top:1px solid #dce5e7;padding-top:10px;background:white}
#vr #evolutions-root .ev-editor-actions{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;margin-left:auto}
#vr #evolutions-root .ev-final-actions{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;border-top:1px solid #dce5e7;padding-top:14px;margin-top:14px}
#vr #evolutions-root .ev-readonly,#vr #evolutions-root .ev-readonly :is(label,legend,select,textarea,span,p){color:#536678}
#vr #evolutions-root .ev-readonly :is(select,textarea,input){opacity:1;-webkit-text-fill-color:#536678;cursor:default}
#vr #evolutions-root .ev-readonly select{appearance:auto}
#vr #evolutions-root .ev-readonly input[type=checkbox]{accent-color:#64748b}
#vr #evolutions-root .ev-adendo-item{padding:10px 0;border-bottom:1px solid #dce5e7}
#vr #evolutions-root .ev-adendo-item p{white-space:pre-wrap;overflow-wrap:anywhere;margin:8px 0}
#vr #evolutions-root .ev-addendum{margin-top:14px}
#vr #evolutions-root .ev-addendum summary{cursor:pointer;color:#065f46;font-weight:600}
#vr #evolutions-root .ev-legacy{font-size:12px;color:#536878;margin:8px 0}
#vr #evolutions-root .ev-confirm{max-width:min(450px,90vw);border:1px solid #cddbdc;border-radius:12px;padding:22px;color:#172b3a;background:white;margin:auto}
#vr #evolutions-root .ev-confirm::backdrop{background:#123b3255}
#vr #evolutions-root .ev-confirm p{font-size:14px;margin:12px 0}
#vr #evolutions-root [hidden]{display:none!important}
@media(max-width:850px){#vr #evolutions-root{display:flex;flex-direction:column;height:auto;min-height:0;overflow:visible}#vr #evolutions-root .va-rail{max-height:250px}#vr #evolutions-root .va-list{flex:auto;max-height:135px}#vr #evolutions-root .ev-main{height:clamp(420px,70dvh,680px);flex:none;padding:14px}}
@media(max-width:550px){#vr #evolutions-root .ev-grid{grid-template-columns:1fr}}
</style>
<div id="evolutions-root" class="va-shell">
    <aside class="va-rail" aria-label="Histórico de evoluções">
        <div class="va-controls">
            <h3>Histórico <span id="ev-count">{{ $evolutions->count() }}</span></h3>
            @if($canCreate)
                <button id="ev-new" type="button" class="ev-btn ev-btn-primary" style="width:100%;margin-top:10px">{{ $draft ? 'Continuar rascunho' : 'Nova evolução' }}</button>
            @endif
            <label class="ev-label" for="ev-kind">Função</label>
            <select id="ev-kind">
                <option value="">Todas as funções</option>
                @foreach($workflow::TYPES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
            <p id="ev-nav-status" class="ev-status" aria-live="polite" role="status" hidden></p>
        </div>
        <div class="va-list">
            @foreach($evolutions as $evolution)
                <button type="button" class="ev-history" aria-pressed="false" data-id="{{ $evolution->id }}" data-kind="{{ $evolution->evolution_type }}">
                    <b>{{ $evolution->recorded_at->format('d/m/Y · H:i') }}</b>
                    <small>{{ $workflow::TYPES[$evolution->evolution_type] ?? $evolution->evolution_type }} · {{ $evolution->professional?->name ?? 'Profissional não identificado' }}</small>
                    @if($addenda->has($evolution->id))<small>{{ $addenda->get($evolution->id)->count() }} adendo(s)</small>@endif
                </button>
            @endforeach
            <small id="ev-empty" @if($evolutions->isNotEmpty()) hidden @endif>Nenhuma evolução nesta função.</small>
        </div>
    </aside>
    <div class="va-pane ev-main">
        @if($draftBlocked)
            <div class="vr-alert">Rascunho preservado. Selecione a função em que ele foi iniciado para continuar.</div>
        @elseif($currentEncounter && count($types)>1)
            <div class="vr-alert">Selecione uma função com uma única categoria de evolução autorizada para registrar.</div>
        @endif
        @if($canCreate)
            <section id="ev-editor">
                <div class="ev-bar">
                    <div><h2>Nova evolução clínica</h2><small>{{ auth()->user()->name }} · Atendimento nº {{ $currentEncounter->id }}</small></div>
                    <div class="ev-badges"><span class="ev-badge ev-kind">{{ $workflow::TYPES[$kind] }}</span><span class="ev-badge ev-draft-label">Rascunho</span></div>
                </div>
                <form id="ev-form" data-url="{{ route('clinical-evolutions.workflow',$currentEncounter) }}" data-token="{{ $token }}" data-revision="{{ $draft?->revision ?? 0 }}" data-csrf="{{ csrf_token() }}">
                    <input type="hidden" name="evolution_type" value="{{ $kind }}">
                    @include('patients.record._evolution_fields',['prefix'=>'ev-edit','readOnly'=>false,'legacy'=>false,'fieldValues'=>$payload])
                    <div class="ev-footer">
                        <p id="ev-save-status" class="ev-status" role="status" aria-live="polite">{{ $draft ? 'Último salvamento: '.\Illuminate\Support\Carbon::parse($draft->updated_at)->format('d/m/Y H:i:s') : 'Ainda não salvo. Clique em Salvar rascunho para gravar.' }}</p>
                        <div class="ev-editor-actions">
                            <button class="ev-btn" id="ev-save" type="button">Salvar rascunho</button>
                            <button class="ev-btn ev-btn-primary" id="ev-complete" type="button">Concluir evolução</button>
                        </div>
                    </div>
                </form>
                <dialog id="ev-confirm" class="ev-confirm">
                    <h2>Concluir evolução clínica?</h2>
                    <p>O registro será incorporado definitivamente ao prontuário. Não poderá ser editado; correções serão registradas por adendos. O atendimento continuará em andamento.</p>
                    <div class="ev-final-actions"><button type="button" class="ev-btn" id="ev-cancel">Cancelar</button><button type="button" class="ev-btn ev-btn-primary" id="ev-confirm-complete">Confirmar conclusão</button></div>
                </dialog>
            </section>
        @endif
        <section id="ev-no-selection" @if($canCreate || $evolutions->isNotEmpty()) hidden @endif>
            <h2>Evoluções clínicas</h2>
            <p class="ev-status">Nenhuma evolução disponível. Para registrar, utilize um atendimento em andamento sob sua responsabilidade e uma função autorizada.</p>
        </section>
        @foreach($evolutions as $e)
            @php
                $raw = $snapshots->get($e->id);
                $savedFields = is_string($raw) ? json_decode($raw,true) : null;
                $legacy = !is_array($savedFields);
                if ($legacy) $savedFields=['subjective_text'=>$e->subjective,'objective_text'=>$e->objective,'assessment_text'=>$e->assessment,'plan_text'=>$e->plan];
            @endphp
            <article class="ev-reading" id="ev-record-{{ $e->id }}" hidden>
                <div class="ev-bar">
                    <div><h2>Evolução clínica</h2><small>{{ $e->recorded_at->format('d/m/Y H:i') }} · {{ $e->professional?->name ?? 'Profissional não identificado' }} · Atendimento nº {{ $e->medical_encounter_id }}</small></div>
                    <div class="ev-badges"><span class="ev-badge ev-kind">{{ $workflow::TYPES[$e->evolution_type] ?? $e->evolution_type }}</span><span class="ev-badge ev-done-label">Concluída</span></div>
                </div>
                @include('patients.record._evolution_fields',[
                    'prefix'=>'ev-read-'.$e->id,'readOnly'=>true,'legacy'=>$legacy,'fieldValues'=>$savedFields,
                    'record'=>$e,'recordAddenda'=>$addenda->get($e->id,collect()),
                    'canAddendum'=>(int)$e->professional_user_id === (int)auth()->id() && $kind === $e->evolution_type,
                ])
                <div class="ev-footer"><p class="ev-status">Registro definitivo · Somente leitura</p></div>
            </article>
        @endforeach
    </div>
</div>
<script>
(()=>{
 const root=document.getElementById('evolutions-root');if(!root)return;
 const get=id=>document.getElementById(id);
 const history=[...root.querySelectorAll('.ev-history')],records=[...root.querySelectorAll('.ev-reading')];
 const editor=get('ev-editor'),form=get('ev-form'),blank=get('ev-no-selection'),kind=get('ev-kind'),navStatus=get('ev-nav-status');
 const draftStatus=get('ev-save-status'),dialog=get('ev-confirm');
 let selected=null,dirty=false,busy=false,blocked=false,completed=false,savedSnapshot='',pendingWrite=null,navigating=false,addendumBusy=false;
 let revision=form?Number(form.dataset.revision):0;
 function size(){
   const available=Math.max(310,Math.floor(window.innerHeight-Math.max(0,root.getBoundingClientRect().top)-18));
   root.style.setProperty('--ev-height',available+'px');
 }
 size();window.addEventListener('resize',size);requestAnimationFrame(size);
 function setupTabs(container){
   const tabs=[...container.querySelectorAll('[role="tab"]')],scroll=container.querySelector('.ev-fields-scroll');
   function activate(tab,focus=false){
     if(!tab)return;
     tabs.forEach(t=>{
       const active=t===tab;t.setAttribute('aria-selected',String(active));t.tabIndex=active?0:-1;
       const panel=get(t.getAttribute('aria-controls'));if(panel)panel.hidden=!active;
     });
     if(scroll)scroll.scrollTop=0;
     if(focus)tab.focus();
   }
   tabs.forEach((tab,i)=>{
     tab.addEventListener('click',()=>activate(tab));
     tab.addEventListener('keydown',event=>{
       const next={ArrowLeft:(i+tabs.length-1)%tabs.length,ArrowRight:(i+1)%tabs.length,Home:0,End:tabs.length-1}[event.key];
       if(next!==undefined){event.preventDefault();activate(tabs[next],true)}
     });
   });
   activate(tabs[0]);return activate;
 }
 if(form)setupTabs(form);
 const recordTabs=new Map(records.map(r=>[r.id,setupTabs(r)]));
 function show(item){
   selected=item;
   if(editor)editor.hidden=!!item;
   records.forEach(r=>r.hidden=r.id!=='ev-record-'+item?.dataset.id);
   history.forEach(b=>b.setAttribute('aria-pressed',String(b===item)));
   get('ev-new')?.setAttribute('aria-pressed',String(!item&&!!editor));
   blank.hidden=!!item||!!editor;
 }
 function apply(){
   const matches=history.filter(b=>{const ok=!kind.value||b.dataset.kind===kind.value;b.hidden=!ok;return ok});
   get('ev-count').textContent=matches.length;get('ev-empty').hidden=matches.length>0;
   if(selected&&!matches.includes(selected))show(matches[0]||null);
   else if(!editor&&!selected)show(matches[0]||null);
 }
 function navFeedback(message,error=false){navStatus.hidden=!message;navStatus.textContent=message;navStatus.dataset.error=String(error);navStatus.dataset.saved=String(!error&&!!message)}
 async function post(url,csrf,data){
   const r=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});
   const body=await r.json().catch(()=>({}));
   if(!r.ok||r.redirected){const ex=new Error(Object.values(body.errors||{}).flat().join(' ')||body.message||('Falha na solicitação (HTTP '+r.status+').'));ex.status=r.status;throw ex}
   return body;
 }
 function values(){
   const p={};for(const [k,v] of new FormData(form)){if(k.endsWith('[]')){(p[k.slice(0,-2)]??=[]).push(v)}else p[k]=v}
   p.symptoms??=[];p.conduct??=[];return p;
 }
 function snapshot(){return JSON.stringify(values())}
 function status(message,error=false,saved=false){if(!draftStatus)return;draftStatus.textContent=message;draftStatus.dataset.error=String(error);draftStatus.dataset.saved=String(saved)}
 function lock(value){busy=value;for(const id of ['ev-save','ev-complete','ev-confirm-complete']){const b=get(id);if(b)b.disabled=value||blocked||completed}}
 function unsavedAdenda(){return [...root.querySelectorAll('.ev-addendum-form textarea')].some(t=>t.value.trim())}
 function reloadRecord(id,section=''){
   const url=new URL(location.href);url.searchParams.set('evolution',String(id));if(section)url.searchParams.set('evolution_section',section);else url.searchParams.delete('evolution_section');
   location.replace(url.toString());
 }
 async function performWrite(action){
   lock(true);const payload=values(),sent=JSON.stringify(payload),fields=[...form.querySelectorAll('input,textarea,select')];
   if(action==='complete')fields.forEach(el=>el.disabled=true);
   status(action==='complete'?'Concluindo...':'Salvando rascunho...');
   try{
      const response=await post(form.dataset.url,form.dataset.csrf,{token:form.dataset.token,revision,action,payload});
      if(!Number.isInteger(response.revision)||typeof response.completed!=='boolean'||(action==='complete'&&(!response.completed||!response.evolution_id))||(action==='save'&&response.completed))throw new Error('Resposta inválida. Confira o registro antes de repetir.');
      revision=response.revision;savedSnapshot=sent;dirty=action==='complete'?false:snapshot()!==savedSnapshot;
      if(response.completed){
         completed=true;dirty=false;busy=false;status('Evolução concluída.',false,true);reloadRecord(response.evolution_id);return true;
      }
      get('ev-new').textContent='Continuar rascunho';
      status('Rascunho salvo em '+response.saved_at+(dirty?' · Há novas alterações.':''),false,!dirty);
      return !dirty;
   }catch(err){
      if([401,403,409,419].includes(err.status))blocked=true;
      status('Não foi possível confirmar o salvamento: '+err.message+(blocked?' Preserve as alterações necessárias antes de reabrir a tela.':''),true);
      return false;
   }finally{if(!completed)fields.forEach(el=>el.disabled=false);lock(false)}
 }
 function write(action){
    if(!form||blocked||completed||addendumBusy)return Promise.resolve(false);
    if(pendingWrite)return action==='save'?pendingWrite:Promise.resolve(false);
    pendingWrite=performWrite(action).finally(()=>{pendingWrite=null});return pendingWrite;
 }
 function navigate(item){
    if(navigating||completed||addendumBusy)return;
    if(item===selected&&item!==null)return;
    if(busy||pendingWrite){navFeedback('Aguarde a confirmação do salvamento.',true);return}
    if(dirty){navFeedback('Há alterações não salvas. Salve o rascunho manualmente antes de abrir outro registro.',true);return}
    navFeedback('');show(item);
 }
 history.forEach(b=>b.addEventListener('click',()=>navigate(b)));
 get('ev-new')?.addEventListener('click',()=>navigate(null));
 kind.addEventListener('change',apply);
 if(form){
    savedSnapshot=snapshot();form.addEventListener('submit',e=>e.preventDefault());
    const edited=()=>{dirty=snapshot()!==savedSnapshot;if(dirty&&!busy&&!blocked)status('Alterações não salvas.')};
    form.addEventListener('input',edited);form.addEventListener('change',edited);
    get('ev-save').addEventListener('click',()=>write('save'));
    get('ev-complete').addEventListener('click',()=>{
       if(busy||blocked||navigating||completed)return;
       if(unsavedAdenda()){status('Há um adendo não concluído. Conclua-o antes de finalizar a evolução.',true);return}
       if(typeof dialog.showModal==='function')dialog.showModal();else if(confirm('Concluir definitivamente a evolução?'))write('complete');
    });
    get('ev-cancel').addEventListener('click',()=>dialog.close());
    get('ev-confirm-complete').addEventListener('click',()=>{dialog.close();write('complete')});
 }
 root.querySelectorAll('.ev-addendum-form').forEach(a=>{
    a.addEventListener('submit',async e=>{
      e.preventDefault();const b=a.querySelector('button'),t=a.querySelector('textarea'),s=a.querySelector('[role=status]');
      if(b.disabled||addendumBusy||!t.value.trim())return;
      if(dirty||busy||navigating){s.textContent='Salve o rascunho antes de concluir um adendo.';s.dataset.error='true';return}
      if([...root.querySelectorAll('.ev-addendum-form textarea')].some(x=>x!==t&&x.value.trim())){s.textContent='Há outro adendo não concluído. Preserve-o antes de continuar.';s.dataset.error='true';return}
      if(!confirm('Concluir o adendo? O registro original será preservado.'))return;
      addendumBusy=true;b.disabled=true;t.readOnly=true;s.textContent='Registrando...';s.dataset.error='false';
      try{const r=await post(a.dataset.url,a.dataset.csrf,{token:a.dataset.token,body:t.value});if(!r.saved)throw new Error('Resposta inválida. Confira o histórico antes de repetir.');t.value='';addendumBusy=false;reloadRecord(a.closest('article').id.replace('ev-record-',''),'addenda')}
      catch(err){s.textContent=err.message;s.dataset.error='true';b.disabled=false;t.readOnly=false;addendumBusy=false}
    });
 });
 const params=new URL(location.href).searchParams,initial=history.find(b=>b.dataset.id===params.get('evolution'));
 if(initial){show(initial);if(params.get('evolution_section')==='addenda'){const record=get('ev-record-'+initial.dataset.id);recordTabs.get(record.id)(record.querySelector('[aria-controls$="-panel-addenda"]'))}}
 apply();
 window.addEventListener('beforeunload',e=>{if((dirty&&!completed)||busy||addendumBusy||unsavedAdenda()){e.preventDefault();e.returnValue=''}});
})();
</script>
@endif
