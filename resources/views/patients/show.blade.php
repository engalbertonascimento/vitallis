@extends('layouts.app')
@section('title', $patient->name . ' | Vitallis')
@section('header', 'Prontuário')
@section('subtitle', 'Atendimento ambulatorial')
@section('content')
@php
    $actor = auth()->user();
    $ok = fn($slug) => $actor->hasPermission($slug);
    abort_unless($ok('patients.view'),403);
    $clinical = $ok('medical_records.view');
    $canNursing = $clinical && $ok('medical_records.nursing.view');
    $canSummary = $clinical && $ok('medical_records.summary.view');
    $canAllergies = $canNursing && $ok('medical_records.allergies.view');
    $sections = [
        'summary' => ['Resumo', $canSummary],
        'nursing' => ['Acolhimento', $canNursing],
        'anamnesis' => ['Anamnese', $clinical && $ok('medical_records.anamnesis.view')],
        'evolutions' => ['Evoluções', $clinical && $ok('medical_records.evolutions.view')],
        'prescriptions' => ['Prescrições', $clinical && $ok('prescriptions.view')],
        'exams' => ['Exames', $clinical && $ok('exams.view')],
        'allergies' => ['Alergias', $canAllergies],
        'encounters' => ['Atendimentos', $clinical && $ok('medical_records.encounters.view')],
        'registration' => ['Cadastro', $ok('patients.registration.view')],
    ];
    $displayName = $patient->social_name ?: $patient->name;
    $current = $clinical ? $activeAppointment : null;
    $unitName = $context ? \App\Models\Unit::whereKey($context->unit_id)->where('network_id',$context->network_id)->value('name') : null;
    $visible = array_filter($sections,fn($entry)=>$entry[1]);
    $activeTab = request('tab',array_key_first($visible));
    abort_unless(is_string($activeTab) && isset($visible[$activeTab]),403,'Aba indisponível para este perfil.');
    $tabLabel = $visible[$activeTab][0];
    $latest = null;
    $alerts = collect();
    if ($context && $canNursing && in_array($activeTab,['summary','allergies'],true)) {
        $source = \App\Models\NursingAssessment::query()->where('patient_id',$patient->id)
            ->where('unit_id',$context->unit_id)->where('network_id',$context->network_id)->latest('created_at')->orderByDesc('id');
        if ($activeTab==='summary') $latest = (clone $source)->first();
        if ($canAllergies) $alerts = $source->whereNotNull('allergies')->whereRaw("trim(allergies) <> ''")->get(['created_at','allergies']);
    }
@endphp
<style>
#vr{color:#172b3a;max-width:1620px;margin:auto;font-size:14px;line-height:1.5}
#vr .vr-id,#vr .vr-page{background:white;border-radius:14px;border:1px solid #dce5e7;box-shadow:0 2px 4px #10372c08}
#vr .vr-id{display:flex;gap:20px;align-items:center;padding:18px 22px;flex-wrap:wrap}
#vr .vr-avatar{display:grid;place-items:center;background:#d1fae5;color:#06634d;border-radius:50%;font-size:22px;width:50px;height:50px;font-weight:600}
#vr .vr-name{flex:1 1 220px;overflow-wrap:anywhere}
#vr .vr-name h1,#vr .vr-content h2{font-size:20px;letter-spacing:-.4px;font-weight:650;line-height:1.4}
#vr .vr-name p,#vr .vr-caption,#vr small{color:#536878;font-size:13px;margin-top:4px;display:block}
#vr .vr-info{min-width:17%;border-left:1px solid #e2e8f0;padding-left:22px}
#vr .vr-info small{margin:0 0 3px}
#vr b,#vr .vr-content h3{font-weight:600}
#vr .vr-live,#vr .vr-warn{font-size:12px;font-weight:600;color:#046248;background:#e0faf0;border-radius:30px;padding:6px 12px}
#vr .vr-live:before{content:"";display:inline-block;width:7px;height:7px;background:#07966b;border-radius:50%;margin-right:7px}
#vr .vr-warn{color:#a52936;background:#fff1f2}
#vr .vr-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:18px 0 12px}
#vr .vr-tabs a{padding:9px 16px;background:#edf2f5;color:#425469;border:1px solid #e0e7ec;border-radius:8px;font-weight:600;font-size:13px;text-decoration:none;text-align:center}
#vr .vr-tabs a:hover{background:#dcf6ef;color:#05604a}
#vr .vr-tabs a[aria-current]{color:white;background:#047857;border-color:#047857}
#vr .vr-tabs a:focus-visible{outline:3px solid #34d399;outline-offset:2px}
#vr .vr-content{padding:22px;overflow-wrap:anywhere}
#vr .vr-alert{background:#fffbef;border:1px solid #f4d79a;border-radius:10px;padding:14px 18px;color:#794112;margin:18px 0}
#vr .vr-alert p,#vr .vr-notes p{white-space:pre-wrap;margin-top:4px}
#vr .vr-grid,#vr .vr-notes{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,145px),1fr));gap:12px;margin-top:20px}
#vr .vr-grid>div{background:#f7fafb;border:1px solid #e3ebef;padding:12px;border-radius:10px}
#vr .vr-grid b{font-size:19px;font-weight:600;display:block;margin-top:4px}
#vr .vr-notes{grid-template-columns:1fr 1fr;gap:20px}
#vr .vr-notes>div,#vr .vr-visit{border-top:1px solid #e2e8f0;padding-top:14px;min-width:0}
#vr .vr-notes p{color:#475569}
#vr .vr-visit{display:flex;gap:16px;justify-content:space-between;flex-wrap:wrap;margin-top:14px}
@media(max-width:760px){#vr .vr-info{border:0;padding:0}#vr .vr-id{gap:12px}#vr .vr-tabs a{flex:1 1 105px;padding:8px}#vr .vr-notes{grid-template-columns:1fr}#vr .vr-content{padding:14px}}

#vr .vt-visit{border:1px solid #dce5e7;border-radius:10px;padding:14px;margin-top:14px}
#vr .vt-visit summary{cursor:pointer;color:#065f46;font-weight:600}
#vr .vt-visit span{color:#475569;font-weight:400}
#vr .vt-view{display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:10px 14px;background:#ecfdf5;border-radius:9px;color:#065f46;margin-top:12px;font-size:13px}
#vr .vt-view a{text-decoration:underline}
</style>
<div id="vr">
 <section class="vr-id">
  <div class="vr-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($displayName,0,1)) }}</div>
  <div class="vr-name"><h1>{{ $displayName }}</h1><p>Nº {{ $patient->id }} · {{ $patient->birth_date?->format('d/m/Y') ?? 'Nascimento não informado' }} @if($patient->birth_date) · {{ $patient->birth_date->age }} anos @endif</p></div>
  <div class="vr-info"><small>Unidade</small><b>{{ $unitName ?: 'Selecione uma unidade' }}</b></div>
  @if($current)
   <div class="vr-info"><small>Profissional</small><b>{{ $current->professional?->name ?? 'Não informado' }}</b></div>
   <span class="vr-live">Em atendimento</span>
  @elseif(!$patient->active)
   <span class="vr-warn">Inativo</span>
  @endif
 </section>
 <nav class="vr-tabs"  aria-label="Seções do prontuário">
 @foreach($visible as $key=>$entry)
    <a href="{{ route('patients.show',['patient'=>$patient->id,'tab'=>$key]) }}" @if($key===$activeTab) aria-current="page" @endif>{{ $entry[0] }}</a>
 @endforeach
 </nav>
 <section class="vr-page">
 @if(!$context && $activeTab!=='registration')
    <div class="vr-content">Selecione a rede e a unidade para consultar os dados clínicos.</div>
 @elseif($activeTab==='summary')
    <div class="vr-content">
      <h2>Resumo clínico</h2>
      @if($canNursing)
       <p class="vr-caption">{{ $latest ? 'Último acolhimento nesta unidade em '.$latest->created_at->format('d/m/Y · H:i') : 'Nenhum acolhimento registrado nesta unidade.' }}</p>
       @if($canAllergies)
       <div class="vr-alert"><b>Alergias informadas</b><p>{{ $alerts->first()?->allergies ?? 'Sem informação registrada.' }}</p>
       @if($alerts->isNotEmpty())<small>Último registro em {{ $alerts->first()->created_at->format('d/m/Y H:i') }} · Consulte o histórico em Alergias.</small>@endif
       </div>
       @endif
       @if($latest)
       <div class="vr-grid">
         @foreach(['Pressão (mmHg)'=>$latest->blood_pressure,'FC (bpm)'=>$latest->heart_rate,'Saturação (%)'=>$latest->oxygen_saturation,'Temperatura (°C)'=>$latest->temperature,'Peso (kg)'=>$latest->weight,'Altura (cm)'=>$latest->height] as $label=>$value)
          <div><small>{{ $label }}</small><b>{{ $value ?? '—' }}</b></div>
         @endforeach
       </div>
       <div class="vr-notes">
        @foreach(['Queixa principal'=>$latest->chief_complaint,'Medicamentos em uso'=>$latest->current_medications,'Antecedentes'=>$latest->medical_history,'Hábitos de vida'=>$latest->lifestyle] as $label=>$value)
        <div><h3>{{ $label }}</h3><p>{{ filled($value) ? $value : 'Não informado' }}</p></div>
        @endforeach
       </div>
       @endif
      @else
        <p class="vr-caption">Seu perfil não permite consultar os dados do acolhimento.</p>
      @endif
    </div>
 @elseif($activeTab==='allergies')
    <div class="vr-content"><h2>Alergias</h2><p class="vr-caption">Registros dos acolhimentos desta unidade, do mais recente ao mais antigo.</p>
    @forelse($alerts as $alert)
      <div class="vr-alert"><b>{{ $alert->created_at->format('d/m/Y H:i') }}</b><p>{{ $alert->allergies }}</p></div>
    @empty
      <p>Sem informação registrada.</p>
    @endforelse
    </div>
 @elseif($activeTab==='encounters')
    <div class="vr-content"><h2>Atendimentos nesta unidade</h2>
    @forelse($medicalEncounters as $visit)
       <div class="vr-visit"><b>{{ $visit->started_at?->format('d/m/Y H:i') }}</b><span>{{ $visit->professional?->name }}</span><span>{{ $visit->specialty?->name }}</span><span>{{ ['in_progress'=>'Em atendimento','completed'=>'Finalizado','cancelled'=>'Cancelado'][$visit->status] ?? 'Outro' }}</span></div>
    @empty
       <p>Nenhum atendimento registrado nesta unidade.</p>
    @endforelse
    </div>
 @else
    @include('patients.record.'.$activeTab)
 @endif
 </section>
</div>

<style id="vt-todas-abas">
#vr .va-shell{display:grid;grid-template-columns:clamp(230px,20vw,298px) minmax(0,1fr);min-height:380px;overflow-wrap:anywhere}
#vr .va-shell [hidden]{display:none!important}
#vr .va-rail{background:#f7fafb;border-radius:14px 0 0 14px;border-right:1px solid #dce6e9;min-width:0}
#vr .va-controls{padding:19px 16px 12px}
#vr .va-controls h3{display:flex;align-items:center;justify-content:space-between;font-size:15px;font-weight:600}
#vr .va-controls span{font-size:12px;color:#08634e;background:#dcf5ec;border-radius:20px;padding:2px 9px}
#vr .va-controls input{display:block;box-sizing:border-box;width:100%;margin-top:12px;border:1px solid #cedbdc;border-radius:8px;background:white;padding:9px 11px;font-size:13px;color:#304557}
#vr .va-controls input::placeholder{color:#607284}
#vr .va-list{padding:3px 12px 14px;max-height:clamp(260px,calc(100dvh - 435px),680px);overflow:auto;scrollbar-width:thin;scrollbar-color:#bfd4cc transparent}
#vr .va-list button{display:block;width:100%;text-align:left;border-radius:8px;cursor:pointer;background:white;border:1px solid #dfe7e9;margin:0 0 9px;padding:12px 13px;font-size:13px;color:#304557;line-height:1.45}
#vr .va-list button[aria-pressed=true]{border-color:#3cab8c;background:#eafff6;box-shadow:inset 3px 0 #059669}
#vr .va-list button:hover{border-color:#3cab8c}
#vr .va-list b{display:block;font-weight:650}
#vr .va-list small{font-size:12px;color:#526777;margin-top:5px}
#vr .va-rail :is(input,button):focus-visible{outline:2px solid #059669;outline-offset:2px}
#vr .va-pane{min-width:0}
#vr .va-pane .vr-content{padding:20px 22px}
#vr .va-pane h2{font-weight:650;font-size:19px;letter-spacing:-.35px}
#vr .va-pane .vr-notes{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
#vr .va-pane .vr-notes h3{color:#065f46;font-size:13px}
#vr .va-pane .vr-notes p{white-space:pre-wrap;overflow-wrap:anywhere}
#vr .va-pane .vt-visit{border:0;padding:0;margin-top:18px}
#vr .va-pane .va-selected>summary{display:block;color:#165947;background:#eff7f4;padding:12px 14px;list-style:none;border-radius:9px;cursor:default;font-weight:600}
#vr .va-selected>summary::-webkit-details-marker{display:none}
#vr .va-pane .vr-visit{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
#vr .va-pane .vr-visit>*:before{display:block;content:attr(data-title);font-weight:600;font-size:13px;color:#065f46;margin:0 0 6px}
#vr .va-pane .vr-alert p{white-space:pre-wrap}
#vr .va-pane .va-blank{margin:22px;color:#546879}
@media(max-width:850px){#vr .va-shell{display:block}#vr .va-rail{border-radius:14px 14px 0 0;border-right:0}#vr .va-list{display:flex;gap:9px;overflow-x:auto;padding-bottom:8px}#vr .va-list button{min-width:min(215px,70vw);width:min(215px,70vw)}#vr .va-controls{display:flex;gap:10px;align-items:center;justify-content:space-between;padding:10px 14px}#vr .va-controls h3{gap:7px}#vr .va-controls input{width:50%;margin:0}}
@media(max-width:620px){#vr .va-pane .vr-notes,#vr .va-pane .vr-visit{grid-template-columns:1fr}#vr .va-pane .vr-content{padding:14px}}
@media print{#vr .va-rail{display:none}#vr .va-shell{display:block}}
</style>
<script>
(()=>{
 const page=document.querySelector('#vr .vr-page');
 if(!page||page.querySelector('#vm')||page.querySelector('.va-rail'))return;
 const active=document.querySelector('#vr .vr-tabs a[aria-current="page"]');
 if(!active)return;
 const tab=new URL(active.href).searchParams.get('tab'),title=active.textContent.trim();
 const make=(tag,cls,text)=>{const x=document.createElement(tag);if(cls)x.className=cls;if(text)x.textContent=text;return x};
 const clean=s=>String(s||'').replace(/\s+/g,' ').trim();
 const fold=s=>clean(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
 const pane=make('div','va-pane'),rail=make('aside','va-rail'),controls=make('div','va-controls'),list=make('div','va-list'),search=make('input'),total=make('span'),heading=make('h3','',tab==='registration'?'Seções':'Histórico');
 const entries=[];
 const add=(name,sub,targets,kind='')=>entries.push({name,sub,targets,kind});
 const content=page.querySelector('.vr-content')||page.firstElementChild;
 const details=[...page.querySelectorAll('details')].filter(d=>!d.parentElement.closest('details,form')&&d.querySelector('summary'));
 if(tab==='registration'){
    const grid=content.querySelector('.vr-notes')||content.querySelector(':scope > .grid');
    if(grid){
      const groups=[[],[],[],[]];
      for(const field of grid.children){
        const key=fold(field.firstElementChild?.textContent);
        const index=/cpf|cns|documento/.test(key)?1:/telefone|celular|e-mail|email/.test(key)?2:/cep|logradouro|rua|numero|complemento|bairro|cidade|estado|endereco/.test(key)?3:0;
        groups[index].push(field);
      }
      for(const el of content.children)if(el!==grid&&el.classList.contains('mt-5'))groups[3].push(el);
      [['Identificação','Nome, nascimento e filiação'],['Documentos','CPF e CNS'],['Contato','Telefone, celular e e-mail'],['Endereço','CEP e localização']].forEach(([name,sub],i)=>{if(groups[i].length)add(name,sub,groups[i])});
    }
 }else{
   const hints=tab==='summary'?[...page.querySelectorAll('.vr-caption')]:[];
   if(tab==='summary'){
      const summary=[...content.querySelectorAll(':scope > .vr-alert,:scope > .vr-grid,:scope > .vr-notes')];
      if(summary.length)add('Resumo clínico','Último acolhimento',[...summary,...hints]);
   }
   for(const d of details){
      const text=clean(d.querySelector('summary').textContent);
      const bits=text.split(/\s*[·•]\s*/);
      const training=false;
      const name=training?bits[0]:(bits.shift()||title);
      const sub=training?bits.slice(1).join(' · '):bits.join(' · ');
      const targets=[d];
      if(tab==='summary'&&!training)targets.push(...hints);
      add(tab==='summary'&&!training?'Último acolhimento':name,tab==='summary'&&!training?text:sub,targets,'');
      d.querySelector('summary').addEventListener('click',e=>{if(!e.target.closest('a,button'))e.preventDefault()});
   }
   if(tab==='allergies')for(const el of content.querySelectorAll('.vr-alert'))add(clean(el.querySelector('b')?.textContent)||'Alergias','Alergias informadas',[el]);
   if(tab==='encounters')for(const el of content.querySelectorAll('.vr-visit')){
      const children=[...el.children];children.forEach((x,i)=>x.dataset.title=['Data e hora','Profissional','Especialidade','Situação'][i]||'');
      add(clean(children[0]?.textContent),children.slice(1).map(x=>clean(x.textContent)).filter(Boolean).join(' · '),[el])
   }
   if(tab==='summary')entries.sort((a,b)=>Number(!!a.kind)-Number(!!b.kind));
 }
 if(!entries.length)add(title,tab==='registration'?'Dados do paciente':'Sem histórico disponível',[]);
 while(page.firstChild)pane.appendChild(page.firstChild);
 page.classList.add('va-shell');page.append(rail,pane);
 rail.setAttribute('aria-label','Navegação de '+title);
 heading.append(total);search.type='search';search.autocomplete='off';search.placeholder=tab==='registration'?'Buscar seção…':'Buscar no histórico…';search.setAttribute('aria-label',search.placeholder);
 controls.append(heading,search);rail.append(controls,list);
 const empty=make('small','','Nenhum resultado.');list.append(empty);
 const box=null,blank=make('p','va-blank','Nenhum registro corresponde à busca.');
 pane.append(blank);
 const allTargets=new Set(entries.flatMap(x=>x.targets));
 let current;
 function select(x){
    current=x;blank.hidden=!!x;
    for(const element of allTargets){
       const chosen=!!x?.targets.includes(element);
       element.hidden=!chosen;
       if(element.tagName==='DETAILS'){element.open=chosen;element.classList.toggle('va-selected',chosen)}
    }
    if(box)box.hidden=entries.some(e=>e.kind)&&!x?.kind;
    for(const item of entries)item.button.setAttribute('aria-pressed',String(item===x));
 }
 for(const x of entries){
    const b=make('button');b.type='button';b.append(make('b','',x.name));
    if(x.sub)b.append(make('small','',x.sub));
    x.button=b;b.onclick=()=>select(x);list.append(b);
 }
 function apply(){
    const q=fold(search.value);
    const found=entries.filter(x=>{x.button.hidden=!fold(x.name+' '+x.sub).includes(q);return !x.button.hidden});
    total.textContent=found.length;empty.hidden=!!found.length;
    select(found.includes(current)?current:found[0]);
 }
 search.addEventListener('input',apply);apply();
 for(const t of pane.querySelectorAll('textarea:not([placeholder]),input[type=text]:not([placeholder])')){
   const name=clean(t.labels?.[0]?.textContent||t.name).slice(0,65);
   t.placeholder=name?'Preencha o campo '+name.toLowerCase()+'…':'Digite aqui…';
 }
})();
</script>
@endsection