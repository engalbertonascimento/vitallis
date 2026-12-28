@extends('layouts.app')
@section('title','Lista de atendimento | Vitallis')
@section('header','Lista de atendimento')
@section('subtitle','Acompanhamento da agenda e das chegadas')
@section('content')
@include('clinic.drafts')
<div id="va">
    <div class="va-title">
        <div><h1>Lista de atendimento</h1>
            <p>{{ $s['global']?'Visão geral':$s['units']->first()->name }}{{ $s['mine']?' · Meus atendimentos':'' }}</p></div>
        <div class="va-refresh"><span id="va-clock" role="status">Atualização a cada 30 s</span><button type="button" id="va-sync">Atualizar</button></div>
    </div>
    @if(session('error') || $errors->any())
        <p role="alert">{{ session('error') ?: $errors->first() }}</p>
    @endif
    <form method="GET" action="{{ route('attendance.index') }}" id="va-filters">
        <input type="hidden" name="linhas" value="{{ $rows->perPage() }}">
        <label>Data<input type="date" name="dia" required value="{{ $day }}"></label>
        @if($s['global'])
            <label>Rede / Unidade<select name="unidade"><option value="">Todas as unidades</option>
                @foreach($s['units'] as $unit)
                    <option value="{{ $unit->id }}" @selected(request()->integer('unidade')===$unit->id)>{{ $unit->network?->name }} · {{ $unit->name }}</option>
                @endforeach
            </select></label>
        @endif
        <label>Especialidade<select name="especialidade">
            <option value="">Todas</option>
            @foreach($specs as $item)
                <option value="{{ $item->id }}" @selected(request()->integer('especialidade')===$item->id)>{{ $item->name }}</option>
            @endforeach
        </select></label>
        @if(!$s['mine'])
            <label>Profissional<select name="profissional" @disabled(!request()->integer('especialidade') || $pros->isEmpty())>
                <option value="">{{ !request()->integer('especialidade') ? 'Escolha a especialidade' : ($pros->isEmpty() ? 'Sem profissionais' : 'Todos') }}</option>
                @foreach($pros as $person)
                    <option value="{{ $person->id }}" @selected(request()->integer('profissional')===$person->id)>{{ $person->name }}</option>
                @endforeach
            </select></label>
        @endif
        <label>Situação<select name="situacao"><option value="">Todas</option>
            @foreach($labels as $key=>$label)
                <option value="{{ $key }}" @selected($state===$key)>{{ $label }}</option>
            @endforeach
        </select></label>
        <label>Paciente<input type="search" name="busca" placeholder="Nome ou nome social" value="{{ request('busca') }}" maxlength="120"></label>
        <button class="va-primary" type="submit">Filtrar</button>
        <a href="{{ route('attendance.index') }}">Limpar</a>
    </form>
    <div id="va-help" role="status" aria-live="polite"></div>
    @include('attendance.board')
</div>
@include('partials.vitallis-confirmacao')
<style>
#va-help:empty{display:none}
#va-help{font-size:13px;color:#475569;padding:0 0 10px}
#va #va-filters :disabled{background:#f1f5f9;color:#64748b;border-color:#e2e8f0;cursor:not-allowed}
#va-filters label:has(select[name=profissional]){flex-basis:182px}

#va{--line:58px;color:#0f172a;font:inherit;font-size:14px}
#va .va-title,#va .va-refresh,#va nav,#va-filters{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
#va .va-title{justify-content:space-between;margin-bottom:16px}
#va h1{font-size:24px;font-weight:600;letter-spacing:-.02em;line-height:1.35}
#va .va-title p,#va-clock,#va small,#va nav{color:#64748b;font-size:13px}
#va [role=alert]{color:#991b1b;background:#fff1f2;padding:10px;border-radius:8px;margin-bottom:12px}
#va :is(input,select,button),#va nav a{font-size:13px;padding:8px 11px;border:1px solid #cbd5e1;border-radius:8px;color:#334155;background:white;line-height:18px}
#va button,#va nav a{cursor:pointer;font-weight:600}
#va :is(a,button,input,select):focus-visible{outline:2px solid #059669;outline-offset:1px}
#va .va-primary{background:#047857;color:white;border-color:#047857;height:38px;padding-inline:19px}
#va .va-primary:hover{background:#065f46}
#va .va-paper,#va-filters{border:1px solid #e2e8f0;background:white;border-radius:12px;box-shadow:0 1px 3px #0f172a09}
#va-filters{padding:13px 16px;align-items:flex-end}
#va-filters label{flex:1 1 125px;min-width:0;font-weight:500;color:#475569;font-size:12px}
#va-filters label:first-of-type{flex:0 0 147px}
#va-filters :is(input,select){display:block;width:100%;min-width:0;margin-top:5px;height:38px;font-weight:400}
#va-filters a{color:#047857;font-size:13px;padding-block:9px}





#va-board{margin-top:14px}
#va .va-wrap{overflow-x:auto;border-radius:12px 12px 0 0}
#va table{width:100%;min-width:940px;table-layout:fixed;border-collapse:collapse;font-size:13px}
#va th,#va td{padding:5px 10px;text-align:left;border-bottom:1px solid #e2e8f0;height:var(--line);font-variant-numeric:tabular-nums}
#va th{height:40px;color:#64748b;background:#f8fafc;font-size:11px;text-transform:uppercase;font-weight:600}
#va th:nth-child(1){width:22%}
#va th:is(:nth-child(2),:nth-child(3),:nth-child(4)){width:82px}
#va th:nth-child(7){width:147px}
#va th:last-child{width:100px}
#va tr:hover{background:#f8fafc}
#va td>:is(span,small,strong,a){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#va td small{font-size:12px}
#va .va-link,#va td strong{font-weight:600}
#va .va-link:hover{color:#047857;text-decoration:underline}
#va td .va-label{border-radius:20px;padding:3px 9px;width:fit-content;font-size:12px;color:#475569;background:#f1f5f9;font-weight:600}
#va .va-label[data-state=waiting]{background:#fef3c7;color:#92400e}
#va .va-label[data-state=in_progress]{background:#dbeafe;color:#1d4ed8}
#va .va-label[data-state=confirmed],#va .va-label[data-state=completed]{background:#d1fae5;color:#065f46}
#va .va-label[data-state=cancelled],#va .va-label[data-state=no_show]{background:#fff1f2;color:#be123c}
#va .va-toggle{font-size:12px;padding:6px 10px}
#va .va-menu{position:fixed;inset:auto;margin:0;background:white;border:1px solid #e2e8f0;border-radius:12px;width:220px;padding:5px;box-shadow:0 10px 28px #0f172a24;max-height:65vh;overflow:auto}
#va .va-menu :is(button,a){display:block;width:100%;text-align:left;border:none;color:#334155;font-size:13px;padding:10px 12px;font-weight:500}
#va .va-menu :is(button,a):hover,#va .va-toggle:hover{background:#ecfdf5;color:#047857}
#va .va-menu button.danger{color:#be123c}
#va nav{justify-content:flex-end;padding:8px 14px;min-height:50px}
#va nav span:first-child{margin-right:auto}
#va nav a{padding:5px 10px;color:#047857}


@media(max-height:780px){#va{--line:52px}#va .va-title{margin-bottom:9px}}
</style>
<script>
(()=>{
 const root=document.querySelector('#va'), clock=root.querySelector('#va-clock'), filters=root.querySelector('#va-filters');
 const current=()=>root.querySelector('#va-board');
 let busy=false, timer, stopped=false;
 const specialty=filters.elements.especialidade, professional=filters.elements.profissional;
 const date=filters.elements.dia, unit=filters.elements.unidade;
 const hint=root.querySelector('#va-help'), apply=filters.querySelector('[type=submit]');
 let request=null;
 function resetPro(label='Escolha a especialidade'){
    if(!professional)return;
    professional.replaceChildren(new Option(label,''));
    professional.disabled=true;
    professional.title=label;
 }
 async function loadOptions(resetSpec){
    request?.abort();
    if(resetSpec) specialty.replaceChildren(new Option('Todas',''));
    resetPro();
    const selected=specialty.value;
    hint.textContent='';
    if(!date.value||(!resetSpec&&!selected)){
        apply.disabled=false;
        specialty.disabled=!date.value;
        request=null;return;
    }
    const currentRequest=request=new AbortController();
    const url=new URL(filters.action);
    url.searchParams.set('dia',date.value);
    if(unit?.value)url.searchParams.set('unidade',unit.value);
    if(selected)url.searchParams.set('especialidade',selected);
    if(selected)resetPro('Carregando…');
    specialty.disabled=resetSpec;
    apply.disabled=true;
    try{
        const response=await fetch(url,{headers:{'X-Vitallis-Filtros':'1','Accept':'application/json'},signal:currentRequest.signal,cache:'no-store'});
        if(response.redirected||!response.ok)throw Error();
        const data=await response.json();
        if(request!==currentRequest)return;
        if(data.scope!==current().dataset.scope){location.reload();return}
        if(resetSpec){
            for(const item of data.specialties)specialty.add(new Option(item.name,item.id));
            if(!data.specialties.length)hint.textContent='Nenhuma especialidade com agendamentos nessa data e unidade.';
        }
        if(selected&&professional){
            if(data.professionals.length){
                resetPro('Todos');
                for(const item of data.professionals)professional.add(new Option(item.name,item.id));
                professional.disabled=false;professional.title='';
            }else resetPro('Sem profissionais');
        }
    }catch(err){
        if(request!==currentRequest)return;
        resetPro('Indisponível');
        hint.textContent='Não foi possível carregar as opções. Clique em Filtrar para recarregar a lista.';
    }finally{
        if(request===currentRequest){request=null;specialty.disabled=false;apply.disabled=false;}
    }
 }
 date.addEventListener('change',()=>loadOptions(true));
 unit?.addEventListener('change',()=>loadOptions(true));
 specialty.addEventListener('change',()=>loadOptions(false));
 filters.addEventListener('submit',e=>{
    if(request){e.preventDefault();return;}
    if(!specialty.value)resetPro();
 });
 if(!specialty.value)resetPro();
 root.addEventListener('toggle',e=>{
   const menu=e.target;
   if(!menu.matches('.va-menu')||e.newState!=='open')return;
   const rect=menu.previousElementSibling.getBoundingClientRect();
   const down=innerHeight-rect.bottom-12, up=rect.top-12, reverse=down<menu.scrollHeight&&up>down;
   menu.style.maxHeight=Math.max(70,reverse?up:down)+'px';
   menu.style.left=Math.max(8,rect.right-menu.offsetWidth)+'px';
   menu.style.top=(reverse?rect.top-menu.offsetHeight-5:rect.bottom+5)+'px';
 },true);
 const opened=()=>root.querySelector('.va-menu:popover-open');
 document.addEventListener('scroll',e=>{if(!e.target.closest?.('.va-menu'))opened()?.hidePopover()},true);
 root.addEventListener('submit',e=>{
    if(e.defaultPrevented || !e.target.matches('form[data-vit-confirm]'))return;
    if(stopped){e.preventDefault();return;}
    stopped=true;
    if(e.submitter)e.submitter.disabled=true;
 });
 window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
 async function refresh(force=false){
   if(stopped||busy||document.hidden||opened()||document.querySelector('dialog[open]'))return;
   const board=current(), wrap=board.querySelector('.va-wrap');
   const bottom=board.querySelector('thead').getBoundingClientRect().bottom+scrollY;
   const space=innerHeight-bottom-board.querySelector('nav').offsetHeight-parseFloat(getComputedStyle(root.parentElement).paddingBottom)-18-(wrap.offsetHeight-wrap.clientHeight);
   const line=Math.max(parseInt(getComputedStyle(root).getPropertyValue('--line')),board.querySelector('tbody tr').offsetHeight);
   const size=Math.min(30,Math.max(1,Math.floor(space/line))), old=Number(board.dataset.size);
   if(size===old&&!force)return;
   const url=new URL(location.href);
   url.searchParams.set('linhas',size);
   url.searchParams.set('page',1+Math.floor((Number(board.dataset.page)-1)*old/size));
   busy=true;
   try{
     const result=await fetch(url,{cache:'no-store',headers:{'X-Vitallis-Lista':'1','Accept':'text/html'}});
     if(result.redirected||[401,403,419].includes(result.status)){location.reload();return}
     if(!result.ok)throw Error();
     const next=new DOMParser().parseFromString(await result.text(),'text/html').querySelector('#va-board');
     if(!next)throw Error();
     if(next.dataset.scope!==board.dataset.scope){location.reload();return}
     if(document.querySelector("dialog[open]")||opened()||stopped||document.hidden||(!force&&board.contains(document.activeElement)))return;
     board.replaceWith(next);
     filters.elements.linhas.value=size;
     url.searchParams.set('page',next.dataset.page);
     history.replaceState(history.state,'',url);
     clock.textContent='Atualizado às '+new Date().toLocaleTimeString('pt-BR');
   }catch{clock.textContent='Falha na atualização. Tente novamente.'}finally{busy=false}
 }
 root.querySelector('#va-sync').onclick=()=>refresh(true);
 window.addEventListener('resize',()=>{clearTimeout(timer);timer=setTimeout(()=>refresh(),260)});
 document.fonts.ready.then(()=>refresh());
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh(true)});
 setInterval(()=>refresh(true),30000);
})();
</script>
@endsection
