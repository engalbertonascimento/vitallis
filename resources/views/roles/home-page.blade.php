@extends('layouts.app')
@section('title','Tela inicial | Vitallis')
@section('header','Funções e Permissões')
@section('subtitle','Tela inicial por função e unidade')
@section('content')
@include('roles._style')
@php
    $homePages = ['automatic' => 'Automática'] + $pages;
    $homeCurrent = $selected ?: 'automatic';
    $homeChoice = old('page_key', isset($homePages[$homeCurrent]) ? $homeCurrent : 'automatic');
    if (!is_string($homeChoice) || !isset($homePages[$homeChoice])) $homeChoice = 'automatic';
    $homeGroups = [];
    foreach ($pages as $key => $label) {
        $group = str_starts_with($key,'pharmacy-') ? 'Farmácia'
            : (in_array($key,['patients','appointments','attendance','schedules'],true) ? 'Assistencial'
            : (in_array($key,['dashboard'],true) ? 'Visão geral' : 'Administração'));
        $homeGroups[$group][$key] = $label;
    }
@endphp
<style>
.vhp-page{gap:10px}
.vhp-page .vhp-summary-target{color:#065f46}
.vhp-page .vhp-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(270px,330px);align-items:start;gap:16px}
.vhp-page .vhp-choices{min-width:0}
.vhp-page .vhp-card-head{padding:20px 22px 16px;border-bottom:1px solid #e8edef;display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap}
.vhp-page h2{font-size:17px;font-weight:650;margin:0;color:#172b3a}
.vhp-page .vhp-card-head p{font-size:12px;color:#64748b;margin:4px 0 0}
.vhp-page .vhp-card-body{padding:18px 22px 22px;display:grid;gap:18px}
.vhp-page .vhp-option{position:relative;display:flex;align-items:center;gap:12px;padding:13px 14px;border:1px solid #dbe4e7;border-radius:10px;background:#fff;min-height:61px;cursor:pointer;min-width:0;transition:border-color .15s,background .15s}
.vhp-page .vhp-option:hover{border-color:#68bc9e;background:#f7fdf9}
.vhp-page .vhp-option:has(input:checked){border-color:#059669;background:#ecfdf5;box-shadow:0 0 0 1px #059669}
.vhp-page .vhp-option:has(input:focus-visible){outline:2px solid #10b981;outline-offset:3px}
.vhp-page .vhp-option:has(input:disabled){cursor:default}
.vhp-page .vhp-option input{appearance:auto;accent-color:#047857;width:17px;height:17px;flex:0 0 17px;margin:0;cursor:inherit}
.vhp-page .vhp-option-text{display:grid;gap:3px;flex:1;min-width:0}
.vhp-page .vhp-option-text strong{font-size:13px;font-weight:600;overflow-wrap:anywhere;color:#243747}
.vhp-page .vhp-option-text small{font-size:12px;color:#64748b;line-height:1.45}
.vhp-page .vhp-option:has(input:checked) .vhp-option-text strong{color:#065f46}
.vhp-page .vhp-auto{min-height:70px}
.vhp-page .vhp-group{display:grid;gap:9px}
.vhp-page .vhp-group h3{margin:0;font-size:12px;font-weight:650;color:#64748b}
.vhp-page .vhp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.vhp-page .vhp-search{max-width:280px;min-width:180px;flex:1}
.vhp-page .vhp-page-list{display:grid;gap:18px;max-height:clamp(210px,40dvh,440px);overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#92b5a9 transparent;padding:2px 5px 5px}
.vhp-page .vhp-list-count{font-size:12px;color:#64748b;margin:0}
.vhp-page .vhp-page-list:focus-visible{outline:2px solid #10b981;outline-offset:2px}
.vhp-page .vhp-summary{overflow:hidden}
.vhp-page .vhp-summary-head{padding:19px 19px 16px;border-bottom:1px solid #e8edef}
.vhp-page .vhp-summary-body{padding:18px 19px;display:grid;gap:14px}
.vhp-page .vhp-selected{padding:15px;border:1px solid #a7e8cc;background:#f0fdf7;border-radius:10px}
.vhp-page .vhp-selected span{display:block;font-size:11px;font-weight:600;color:#047857;margin-bottom:5px}
.vhp-page .vhp-selected strong{font-size:17px;font-weight:650;color:#065f46;overflow-wrap:anywhere}
.vhp-page .vhp-notice{font-size:12px;line-height:1.55;color:#64748b;margin:0}
.vhp-page .vhp-saved-line{display:flex;flex-direction:column;gap:4px;padding:12px 0 0;border-top:1px solid #e8edef}
.vhp-page .vhp-saved-line span{font-size:12px;color:#64748b}
.vhp-page .vhp-saved-line strong{font-size:13px;font-weight:600;overflow-wrap:anywhere}
.vhp-page .vhp-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px 19px;background:#fff;border:1px solid var(--vrp-border);border-radius:10px}
.vhp-page .vhp-footer .vrp-btn{padding:9px 16px}
.vhp-page .vhp-dirty{color:#a16207;font-size:12px;font-weight:600}
.vhp-page .vhp-empty{padding:10px 0;font-size:13px;color:#64748b}
@media(max-width:1050px){.vhp-page .vhp-layout{grid-template-columns:minmax(0,1fr) minmax(235px,280px)}.vhp-page .vhp-grid{grid-template-columns:1fr}}
@media(max-width:760px){.vhp-page .vhp-layout{grid-template-columns:1fr}.vhp-page .vhp-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.vhp-page .vhp-card-body,.vhp-page .vhp-card-head{padding-left:15px;padding-right:15px}}
@media(max-width:460px){.vhp-page .vhp-grid{grid-template-columns:1fr}.vhp-page .vhp-search{max-width:none;width:100%}.vhp-page .vhp-footer .vrp-actions{width:100%;justify-content:flex-end}}

/* Tela inicial: aproveita a altura útil sem modificar o cabeçalho compartilhado. */
.vhp-page .vhp-card-head{padding:12px 18px 10px;gap:8px}
.vhp-page .vhp-card-body{padding:12px 18px 14px;gap:10px}
.vhp-page .vhp-option{min-height:44px;padding:8px 12px}
.vhp-page .vhp-auto{min-height:54px}
.vhp-page .vhp-group{gap:5px;align-content:start}
.vhp-page .vhp-grid{gap:7px}
.vhp-page .vhp-page-list{gap:10px;align-content:start;max-height:clamp(180px,40dvh,440px)}
.vhp-page .vhp-summary-head{padding:12px 16px 10px}
.vhp-page .vhp-summary-body{padding:12px 16px;gap:10px}
.vhp-page .vhp-selected{padding:10px 12px}
.vhp-page .vhp-saved-line{padding-top:8px}
.vhp-page .vhp-footer{padding:8px 12px}
.vhp-page .vhp-footer .vrp-btn{padding:7px 13px}
.vhp-page [data-vhp-form]{display:flex!important;flex-direction:column;gap:10px!important;min-width:0}
@media(min-width:761px){
    .vhp-page[data-vhp-fit]{min-height:0;box-sizing:border-box}
    .vhp-page[data-vhp-fit]>*{flex-shrink:0}
    .vhp-page[data-vhp-fit]>[data-vhp-form]{flex:1 1 0;min-height:0}
    .vhp-page[data-vhp-fit] .vhp-layout{flex:1 1 0;min-height:0;align-items:start;grid-template-rows:minmax(0,1fr)}
    .vhp-page[data-vhp-fit] .vhp-choices{height:100%;min-height:0;display:flex;flex-direction:column;box-sizing:border-box}
    .vhp-page[data-vhp-fit] .vhp-card-head{flex-shrink:0}
    .vhp-page[data-vhp-fit] .vhp-card-body{display:flex;flex-direction:column;flex:1 1 0;min-height:0}
    .vhp-page[data-vhp-fit] .vhp-card-body>*{flex-shrink:0}
    .vhp-page[data-vhp-fit] .vhp-page-list{flex:1 1 0;min-height:0;max-height:none;overflow:auto}
    .vhp-page[data-vhp-fit] .vhp-footer{flex-shrink:0}
}
</style>
<div class="vrp-shell vhp-page">
    <div class="vrp-head">
        <h1>Central de Funções e Permissões</h1>
        <div class="vrp-actions">
            <a href="{{ route('roles.index',$query) }}" class="vrp-btn">Voltar para funções</a>
            @if(auth()->user()->hasPermission('roles.manage'))
                <a class="vrp-btn" href="{{ route('roles.create',$query) }}">+ Nova função</a>
            @endif
        </div>
    </div>
    @include('roles._errors')
    @include('roles._context-selector',['contextSection'=>'home'])
    <div class="vrp-toolbar vrp-mode-toolbar">
        <div class="vrp-actions" aria-label="Tipo de configuração">
            <a href="{{ route('roles.edit',['role'=>$role->id]+$query) }}" class="vrp-btn">Nesta unidade</a>
            <a href="{{ route('roles.home-page',['role'=>$role->id]+$query) }}" class="vrp-btn vrp-btn-primary" aria-current="page">Tela inicial</a>
            @if(\App\Services\RolePermissionAccess::defaults(auth()->user(),$role,$unit))
                <a href="{{ route('roles.edit',['role'=>$role->id,'mode'=>'defaults']+$query) }}" class="vrp-btn">Padrão da função</a>
            @endif
        </div>
    </div>
    @if($selected&&!isset($pages[$selected]))
        <div class="vrp-inline-note">A tela inicial gravada não está mais autorizada. O sistema utiliza uma alternativa disponível.</div>
    @endif
    @unless($canSave)
        <div class="vrp-inline-note">Somente leitura. Seu acesso não permite alterar esta configuração.</div>
    @endunless
    <form method="POST" data-vhp-form data-current="{{ $homeCurrent }}" action="{{ route('roles.update-home-page',['role'=>$role->id]+$query) }}" style="display:grid;gap:16px">
        @csrf @method('PUT')
        <input type="hidden" name="network_id" value="{{ $unit->network_id }}">
        <input type="hidden" name="unit_id" value="{{ $unit->id }}">
        <input type="hidden" name="previous" value="{{ $selected }}">
        <div class="vhp-layout">
            <section class="vrp-panel vhp-choices" aria-labelledby="vhp-choice-title">
                <div class="vhp-card-head">
                    <div>
                        <h2 id="vhp-choice-title">Página de entrada da função</h2>
                        <p>Selecione qual tela será aberta após o login.</p>
                    </div>

                </div>
                <div class="vhp-card-body">
                    <label class="vhp-option vhp-auto">
                        <input type="radio" name="page_key" value="automatic" data-label="Automática" @checked($homeChoice==='automatic') @disabled(!$canSave)>
                        <span class="vhp-option-text">
                            <strong>Automática</strong>
                            <small>Abre a primeira tela autorizada disponível.</small>
                        </span>
                    </label>
                    <div data-vhp-search-toolbar style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap"><p class="vhp-list-count" data-vhp-count aria-live="polite">{{ count($pages) }} {{ count($pages)===1?'página disponível':'páginas disponíveis' }}</p><div style="width:320px;max-width:100%;min-width:0"><input class="vhp-search" type="search" data-vhp-search placeholder="Pesquisar página ou módulo" aria-label="Pesquisar página ou módulo" autocomplete="off" @disabled(!$pages)></div></div>
                    <div class="vhp-page-list" data-vhp-list role="region" aria-label="Páginas disponíveis" tabindex="0">
                    @foreach($homeGroups as $group=>$items)
                        <div class="vhp-group" data-vhp-group>
                            <h3>{{ $group }}</h3>
                            <div class="vhp-grid">
                                @foreach($items as $key=>$label)
                                    <label class="vhp-option" data-vhp-option data-search="{{ $group.' '.$label }}">
                                        <input type="radio" name="page_key" value="{{ $key }}" data-label="{{ $label }}" @checked($homeChoice===$key) @disabled(!$canSave)>
                                        <span class="vhp-option-text"><strong>{{ $label }}</strong></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    @unless($pages)<p class="vhp-empty">Esta função não possui páginas de entrada disponíveis.</p>@endunless
                    <p class="vhp-empty" data-vhp-empty hidden>Nenhuma página encontrada. A opção automática continua disponível.</p>
                    </div>
                </div>
            </section>
            <aside class="vrp-panel vhp-summary" aria-label="Resumo da configuração">
                <div class="vhp-summary-head"><h2>Resumo da configuração</h2></div>
                <div class="vhp-summary-body">
                    <div class="vhp-selected">
                        <span>Tela selecionada</span>
                        <strong data-vhp-selected aria-live="polite">{{ $homePages[$homeChoice] }}</strong>
                    </div>
                    <p class="vhp-notice">Esta preferência vale somente para <strong>{{ $role->name }}</strong> em <strong>{{ $unit->name }}</strong>.</p>
                    <p class="vhp-notice">Se a tela selecionada deixar de estar autorizada, outra página disponível será aberta automaticamente. Permissões individuais continuam valendo.</p>
                    <div class="vhp-saved-line">
                        <span>Configuração gravada</span>
                        <strong>{{ $homePages[$homeCurrent] ?? 'Indisponível — alternativa automática' }}</strong>
                    </div>
                </div>
            </aside>
        </div>
        <footer class="vhp-footer">
            <span class="vrp-muted" data-vhp-status aria-live="polite">{{ $homeChoice!==$homeCurrent?'Alteração não salva':'Nenhuma alteração pendente' }}</span>
            <div class="vrp-actions">
                <a class="vrp-btn" href="{{ route('roles.edit',['role'=>$role->id]+$query) }}">{{ $canSave?'Cancelar':'Voltar' }}</a>
                @if($canSave)<button type="submit" class="vrp-btn vrp-btn-primary">Salvar tela inicial</button>@endif
            </div>
        </footer>
    </form>
</div>
<script>
(()=>{
    const form=document.querySelector('[data-vhp-form]');
    if(!form)return;

    // Limita a altura pela área de trabalho real, inclusive quando main tem rolagem própria.
    const page=form.closest('.vhp-page');
    const layout=form.querySelector('.vhp-layout');
    const list=form.querySelector('[data-vhp-list]');
    const summary=form.querySelector('.vhp-summary');
    function fitHomePage(){
        page.removeAttribute('data-vhp-fit');
        page.style.height='';
        if(window.innerWidth<=760)return;
        let bottom=document.documentElement.clientHeight;
        let top=page.getBoundingClientRect().top;
        let padding=0;
        for(let parent=page.parentElement;parent&&parent!==document.body;parent=parent.parentElement){
            const style=getComputedStyle(parent);
            padding+=parseFloat(style.paddingBottom)||0;
            if(/^(auto|scroll|hidden|clip)$/.test(style.overflowY)&&parent.clientHeight>0){
                bottom=Math.min(bottom,parent.getBoundingClientRect().top+parent.clientTop+parent.clientHeight);
                top+=parent.scrollTop;
                break;
            }
        }
        const height=Math.floor(bottom-top-padding-4);
        if(height<=0)return;
        page.style.height=height+'px';
        page.setAttribute('data-vhp-fit','');
        // Em telas muito pequenas ou avisos excepcionalmente longos, não oculte controles.
        if(list.clientHeight<60||summary.offsetHeight>layout.clientHeight||form.getBoundingClientRect().bottom>page.getBoundingClientRect().bottom+1){
            page.removeAttribute('data-vhp-fit');
            page.style.height='';
        }
    }
    let fitFrame=0;
    function scheduleFit(){cancelAnimationFrame(fitFrame);fitFrame=requestAnimationFrame(fitHomePage);}
    fitHomePage();
    window.addEventListener('resize',scheduleFit);
    window.addEventListener('pageshow',scheduleFit);
    document.fonts?.ready.then(scheduleFit);
    if(typeof ResizeObserver!=='undefined'){
        const observer=new ResizeObserver(scheduleFit);
        // Observe only fixed controls, not the flexible list (avoids resize loops).
        for(const child of page.children)if(child!==form&&child.tagName!=='SCRIPT')observer.observe(child);
    }
    const radios=[...form.querySelectorAll('input[name="page_key"]')];
    const status=form.querySelector('[data-vhp-status]'), selected=form.querySelector('[data-vhp-selected]');
    const search=form.querySelector('[data-vhp-search]');
    const normalize=value=>value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
    function update(){
        const radio=radios.find(r=>r.checked);
        if(!radio)return;
        selected.textContent=radio.dataset.label;
        const changed=radio.value!==form.dataset.current;
        status.textContent=changed?'Alteração não salva':'Nenhuma alteração pendente';
        status.classList.toggle('vhp-dirty',changed);
    }
    const initial=radios.find(r=>r.checked)?.value;
    let submitting=false;
    form.addEventListener('submit',event=>{if(!event.defaultPrevented)submitting=true;});
    window.addEventListener('pageshow',()=>{submitting=false;});
    window.addEventListener('vitallis:pending-navigation',event=>{
        event.detail.dirty=event.detail.dirty||radios.find(r=>r.checked)?.value!==initial;
    });
    window.addEventListener('vitallis:navigation-approved',()=>{submitting=true;});
    window.addEventListener('beforeunload',event=>{
        if(!submitting&&radios.find(r=>r.checked)?.value!==initial){
            event.preventDefault();event.returnValue='';
        }
    });
    radios.forEach(r=>r.addEventListener('change',update));
    if(search)search.addEventListener('keydown',event=>{if(event.key==='Enter')event.preventDefault();});
    if(search)search.addEventListener('input',()=>{
        const q=normalize(search.value);let count=0;
        for(const group of form.querySelectorAll('[data-vhp-group]')){
            let matches=0;
            for(const option of group.querySelectorAll('[data-vhp-option]')){
                const visible=normalize(option.dataset.search).includes(q);
                option.hidden=!visible;if(visible){matches++;count++;}
            }
            group.hidden=!matches;
        }
        form.querySelector('[data-vhp-empty]').hidden=count!==0;
        form.querySelector('[data-vhp-count]').textContent=count+' '+(count===1?'página disponível':'páginas disponíveis');
        form.querySelector('[data-vhp-list]').scrollTop=0;
    });
    update();
})();
</script>
@endsection
