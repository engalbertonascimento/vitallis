@php
    $vtGroups = auth()->user() ? (\App\Services\PharmacyNavigation::navigation(auth()->user())['catalog'] ?? []) : [];
@endphp
@if(isset($vtGroups[$kind]))
<style>
.vac{min-width:0;max-width:100%;container-type:inline-size}
.vac-grid{display:grid;grid-template-columns:210px minmax(0,1fr);align-items:start;gap:16px}
.vac-panel,.vac-nav,.vac-list{min-width:0}
.vac-nav,.vac-list{background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden}
.vac-nav{padding:7px;max-height:var(--vac-height,75vh);overflow-y:auto;scrollbar-width:thin}
.vac-nav h2{padding:9px 11px 12px;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#64748b}
.vac-nav a{display:flex;align-items:center;gap:9px;padding:10px 11px;min-height:40px;font-size:13px;line-height:1.35;font-weight:500;color:#475569;border-radius:7px;overflow-wrap:anywhere}
.vac-nav a+a{margin-top:2px}
.vac-nav a:hover{background:#f1f5f9}
.vac-nav a[aria-current=page]{background:#ecfdf5;color:#065f46;box-shadow:inset 3px 0 #059669;font-weight:650}
.vac-nav a[aria-current=page]:after{content:"";margin-left:auto;width:7px;height:7px;flex:none;transform:rotate(45deg);border-top:2px solid;border-right:2px solid}
.vac-toggle{display:none}
.vac :focus-visible{outline:2px solid #047857;outline-offset:-2px}
.vac-list{display:flex;flex-direction:column;max-height:var(--vac-height,72vh)}
.vac-list> :not(.vac-scroll){flex:none}
.vac-head{padding:14px 16px 10px;overflow-wrap:anywhere}
.vac-head h1{font-size:18px;line-height:1.35}
.vac-list .vac-filter{display:grid;grid-template-columns:minmax(0,1fr) minmax(120px,19%) auto auto;gap:10px;padding:4px 16px 14px;border-bottom:1px solid #e2e8f0;align-items:end}
.vac-filter label{min-width:0;font-size:12px}
.vac-filter select,.vac-filter input{width:100%;min-width:0}
.vac-filter a{text-align:center}
.vac-scroll{overflow:auto;min-height:0;scrollbar-width:thin}
.vac-scroll table{border-collapse:separate;border-spacing:0;width:100%;font-size:13px}
.vac .vac-scroll th,.vac .vac-scroll td{padding:9px 12px;border-bottom:1px solid #f1f5f9}
.vac-scroll th{position:sticky;top:0;z-index:1;background:#f8fafc;white-space:nowrap;font-size:11px;letter-spacing:.03em}
.vac-scroll td:nth-child(-n+2){overflow-wrap:anywhere}
.vac-scroll td:nth-child(5){white-space:nowrap;width:1%}
.vac-scroll td:nth-child(5) :is(a,button){padding:5px 9px}
.vac-pages{padding:9px 14px;overflow:auto;border-top:1px solid #e2e8f0}
.vac-pages:empty{display:none}
.vac-list>[role=alert]{margin:0 16px 10px}
.vac[data-compact] .vac-grid{grid-template-columns:minmax(0,1fr);gap:10px}
.vac[data-compact] .vac-nav{max-height:48vh}
.vac[data-compact] .vac-toggle{display:flex;width:100%;justify-content:space-between;align-items:center;gap:8px;text-align:left;padding:6px 9px;font-size:14px;font-weight:600;color:#065f46}
.vac-toggle:after{content:"";width:8px;height:8px;flex:none;transform:rotate(45deg);border-bottom:2px solid;border-right:2px solid;margin-right:6px}
.vac-toggle[aria-expanded=true]:after{transform:rotate(225deg)}
.vac[data-compact] .vac-nav h2,.vac[data-compact] .vac-toggle[aria-expanded=false]+nav{display:none}
.vac[data-compact] .vac-list{max-height:var(--vac-height,none)}
@container(max-width:640px){
.vac-list .vac-filter{grid-template-columns:minmax(0,1fr) auto auto;padding:4px 12px 12px;gap:8px}
.vac-filter label:first-child{grid-column:1/-1}
.vac-head{padding:12px}
.vac-scroll :is(table,tbody,tr,td){display:block;width:100%}
.vac-scroll thead{position:absolute;clip-path:inset(50%);height:1px;overflow:hidden}
.vac-scroll tr{padding:8px 12px;display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px;border-bottom:1px solid #e2e8f0}
.vac .vac-scroll td{padding:3px 0;width:auto;border:0}
.vac .vac-scroll td:first-child{flex-basis:100%}
.vac .vac-scroll td:nth-child(2):before{content:"Código · ";color:#64748b}
.vac-scroll td:nth-child(4){flex-basis:100%}
.vac-scroll td:nth-child(5)>div{flex-wrap:wrap;justify-content:flex-start}
}
@container(max-width:360px){.vac-filter label:nth-child(2){grid-column:1/-1}.vac-list .vac-filter{grid-template-columns:1fr 1fr}}
</style>
<div class="vac-nav">
    <h2>Tipos de cadastro</h2>
    <button type="button" class="vac-toggle" aria-controls="vac-types" aria-expanded="false">Trocar cadastro · {{ $vtGroups[$kind] }}</button>
    <nav id="vac-types" aria-label="Cadastros auxiliares">
        @foreach($vtGroups as $vtKey => $vtLabel)
            <a href="{{ route('pharmacy.catalog.index',$vtKey) }}" @if($kind === $vtKey) aria-current="page" @endif>{{ $vtLabel }}</a>
        @endforeach
    </nav>
</div>
<script>
(()=>{
 const root=document.currentScript.closest('.vac'),nav=root.querySelector('.vac-nav'),toggle=nav.querySelector('button');
 const expand=value=>toggle.setAttribute('aria-expanded',String(value));
 toggle.addEventListener('click',()=>expand(toggle.getAttribute('aria-expanded')!=='true'));
 nav.addEventListener('keydown',e=>{if(e.key==='Escape'){expand(false);toggle.focus()}});
 function size(){
   const compact=root.clientWidth<960;
   root.toggleAttribute('data-compact',compact);
   const list=root.querySelector('.vac-list');
   if(!list)return;
   const top=root.getBoundingClientRect().top+window.scrollY;
   const pad=parseFloat(getComputedStyle(root.parentElement).paddingBottom)||0;
   const available=Math.floor(window.innerHeight-top-pad-4-(compact?nav.offsetHeight+10:0));
   const fixed=[...list.children].reduce((n,x)=>n+(x.classList.contains('vac-scroll')?0:x.offsetHeight),0);
   root.style.setProperty('--vac-height',available>=fixed+155?available+'px':'none');
 }
 function start(){
   size();
   window.addEventListener('resize',size);
   if(window.ResizeObserver){
     const observer=new ResizeObserver(size);
     observer.observe(root);observer.observe(nav);
     root.querySelectorAll('.vac-list > :not(.vac-scroll)').forEach(el=>observer.observe(el));
   }
   const current=nav.querySelector('[aria-current=page]');
   if(current && nav.scrollHeight>nav.clientHeight)nav.scrollTop=current.getBoundingClientRect().top-nav.getBoundingClientRect().top-nav.clientHeight/2;
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
</script>
@endif
