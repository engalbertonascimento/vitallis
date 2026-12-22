@if($user->hasPermission('patients.view') && $user->hasPermission('medical_records.view'))
<div id="vqp">
    <button type="button" id="vqp-open" aria-haspopup="dialog" aria-controls="vqp-box" aria-keyshortcuts="F2" aria-label="Buscar paciente" title="Buscar paciente (F2)">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.75"/><path d="m16 16 5 5"/></svg>
        <span>Buscar paciente</span><kbd>F2</kbd>
    </button>
    <dialog id="vqp-box" aria-labelledby="vqp-title" aria-describedby="vqp-help">
        <div class="vqp-top">
            <span class="vqp-symbol">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="7" r="3.5"/><path d="M2.5 20v-1a6.5 6.5 0 0 1 13 0v1m3-14v6m-3-3h6"/></svg>
            </span>
            <div><h2 id="vqp-title">Buscar paciente</h2>
            <p id="vqp-help">Preencha um ou mais campos. Todos os critérios serão combinados.</p></div>
            <button type="button" id="vqp-x" aria-label="Fechar busca" title="Fechar (Esc)">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>
            </button>
        </div>
        <form id="vqp-form" method="post" autocomplete="off" action="{{ route('patients.quick-search', [], false) }}">
            @csrf
            <div class="vqp-grid">
                <label class="vqp-wide">Nome ou nome social
                    <input name="name" maxlength="120" placeholder="Ex.: Ana Souza" autofocus>
                </label>
                <label>Data de nascimento<input type="date" name="birth_date"></label>
                <label>CPF<input name="cpf" inputmode="numeric" maxlength="14" placeholder="000.000.000-00"></label>
                <label>CNS<input name="cns" inputmode="numeric" maxlength="20" placeholder="15 dígitos"></label>
                <label>Nº do paciente<input name="patient_id" inputmode="numeric" maxlength="15" placeholder="Ex.: 125"></label>
            </div>
            <details>
                <summary>Mais filtros</summary>
                <div class="vqp-grid">
                    <label class="vqp-wide">Nome da mãe<input name="mother_name" maxlength="120" placeholder="Nome completo ou parcial"></label>
                    <label>Telefone<input name="phone" inputmode="tel" maxlength="22" placeholder="(71) 90000-0000"></label>
                </div>
            </details>
            <div class="vqp-actions">
                <button type="reset">Limpar</button>
                <button type="submit" id="vqp-submit" disabled>Pesquisar</button>
            </div>
        </form>
        <div class="vqp-out">
            <p id="vqp-msg" role="status" aria-live="polite"></p>
            <ul id="vqp-items"></ul>
            <nav aria-label="Resultados da busca" hidden>
                <button type="button" id="vqp-prev">Anterior</button><span></span><button type="button" id="vqp-next">Próxima</button>
            </nav>
        </div>
    </dialog>
</div>
<style>
[data-context-header] > div:has(> #vqp){display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);gap:16px}
[data-context-header] > div:has(> #vqp) > :last-child{justify-self:end;max-width:100%;min-width:0}
[data-context-header] > div:has(> #vqp) > :last-child :is(summary span,p){overflow-wrap:anywhere}
#vqp{font-size:14px;line-height:1.45;color:#0f172a}
#vqp svg{width:19px;height:19px;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}
#vqp button,#vqp summary{cursor:pointer}
#vqp :is(button,a,summary):focus-visible{outline:3px solid #6ee7b7;outline-offset:2px}
#vqp-open{display:flex;align-items:center;gap:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:10px;padding:9px 13px;font-weight:600;white-space:nowrap}
#vqp-open:hover{background:#d1fae5;border-color:#6ee7b7}
#vqp-open kbd{margin-left:20px;color:#047857;border:1px solid #b9e7d6;border-radius:5px;padding:1px 6px;font-weight:500;line-height:17px;font-family:inherit;font-size:11px;background:white}
#vqp-box{position:fixed;inset:0;margin:auto;padding:0;width:min(720px,94vw);max-width:94vw;max-height:90dvh;overflow:auto;overscroll-behavior:contain;border:1px solid #e2e8f0;border-radius:18px;background:#fff;color:#0f172a;box-shadow:0 24px 85px #0f172a38;text-align:left}
#vqp-box::backdrop{background:rgba(15,30,43,.39);backdrop-filter:blur(2px)}
html:has(#vqp-box[open]){overflow:hidden}
#vqp .vqp-top{display:flex;align-items:center;gap:14px;padding:20px 24px;border-bottom:1px solid #e2e8f0}
#vqp .vqp-symbol,#vqp-x{display:grid;place-items:center;flex:none;width:42px;height:42px;border-radius:12px;color:#047857;background:#d1fae5}
#vqp .vqp-symbol svg{width:24px;height:24px}
#vqp #vqp-title{font-size:19px;line-height:1.35;font-weight:650;letter-spacing:-.02em}
#vqp-help,#vqp-msg{color:#64748b;font-size:13px;margin-top:4px}
#vqp-x{margin-left:auto;background:transparent;color:#475569;width:32px;height:32px}
#vqp-x:hover{background:#f1f5f9}
#vqp-form{padding:21px 24px}
#vqp .vqp-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
#vqp .vqp-wide{grid-column:span 2}
#vqp label{display:block;color:#334155;font-size:13px;font-weight:600;min-width:0}
#vqp input:not([type=hidden]){display:block;background:white;width:100%;min-width:0;border:1px solid #cbd5e1;border-radius:8px;margin-top:6px;padding:9px 11px;font-size:14px;font-weight:400;color:#0f172a;height:42px}
#vqp input::placeholder{color:#8492a6}
#vqp input:focus{outline:0;border-color:#059669;box-shadow:0 0 0 3px #d1fae5}
#vqp summary{font-weight:600;color:#047857;font-size:13px;margin:17px 0 0;width:fit-content}
#vqp details[open] summary{margin-bottom:12px}
#vqp .vqp-actions,#vqp nav:not([hidden]){display:flex;justify-content:flex-end;align-items:center;gap:10px;margin-top:20px}
#vqp :is(.vqp-actions,nav) button{padding:9px 18px;font-weight:600;border:1px solid #cbd5e1;color:#334155;border-radius:8px;background:white}
#vqp :is(.vqp-actions,nav) button:hover{background:#f8fafc}
#vqp #vqp-submit{background:#047857;color:white;border-color:#047857}
#vqp #vqp-submit:hover{background:#065f46}
#vqp button:disabled{opacity:.5;cursor:default}
#vqp .vqp-out{background:#f8fafc;border-top:1px solid #e2e8f0;padding:13px 24px}
#vqp-msg{margin:0;font-weight:500}
#vqp-items{margin:0;padding:0;list-style:none}
#vqp-items a{display:flex;align-items:center;gap:12px;background:white;border:1px solid #e2e8f0;border-radius:10px;margin-top:9px;padding:11px 14px;text-decoration:none;color:#0f172a}
#vqp-items a:hover{border-color:#6ee7b7}
#vqp-items strong{overflow-wrap:anywhere;font-weight:600}
#vqp-items small{display:block;font-size:12px;color:#64748b}
#vqp-items b{margin-left:auto;color:#047857;font-size:13px;flex:none;font-weight:600}
#vqp nav:not([hidden]){margin:10px 0 0;justify-content:space-between;font-size:12px}
@media(max-width:1300px){
[data-context-header] > div:has(> #vqp){display:flex;gap:12px}
#vqp-open kbd{display:none}
}
@media(max-width:1080px){
#vqp-open span{display:none}
#vqp-open{padding:10px}
}
@media(max-width:620px){
#vqp .vqp-grid{grid-template-columns:1fr 1fr;gap:12px}
#vqp-form,#vqp .vqp-top,#vqp .vqp-out{padding:14px}
#vqp .vqp-symbol{display:none}
#vqp-items a{flex-wrap:wrap;gap:5px}
#vqp label:has([name=birth_date]),#vqp label:has([name=patient_id]),#vqp label:has([name=phone]){grid-column:span 2}
}
/* vitallis-atalho-3 */
#vqp-open{background:transparent;color:#047857;border:none;justify-content:center;height:42px;transition:background .15s}
#vqp-open:hover{background:#ecfdf5;border:none}
#vqp-open kbd{display:none}
</style>
<script>
(() => {
    const root=document.querySelector('#vqp'), el=sel=>root.querySelector(sel);
    const box=el('dialog'), form=el('form'), msg=el('#vqp-msg'), list=el('ul'), nav=el('nav');
    const submit=el('#vqp-submit'), fields=Array.from(form.querySelectorAll('input:not([type=hidden])'));
    const intro='Informe pelo menos um campo para pesquisar.';
    let req=null, page=1, opener;
    function clearResults() {
        req?.abort(); req=null;
        list.replaceChildren(); nav.hidden=true;
        msg.textContent=fields.some(f=>f.value.trim())?'Pressione Enter ou clique em Pesquisar.':intro;
        submit.disabled=!fields.some(f=>f.value.trim());
        submit.textContent='Pesquisar';
        fields.forEach(f=>f.setCustomValidity(''));
    }
    function openSearch(){
        if(box.open || document.querySelector('dialog[open]'))return;
        opener=document.activeElement;
        clearResults();box.showModal();box.scrollTop=0;fields[0].focus();
    }
    el('#vqp-open').onclick=openSearch;
    el('#vqp-x').onclick=()=>box.close();
    document.addEventListener('keydown',e=>{
        if(e.key==='F2' && !e.defaultPrevented && !e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.repeat){
            e.preventDefault();openSearch();
        }
    });
    box.addEventListener('click',e=>{
        const r=box.getBoundingClientRect();
        if(e.target===box && (e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom))box.close();
    });
    box.addEventListener('close',()=>{form.reset();el('details').open=false;opener?.focus();});
    window.addEventListener('pagehide',()=>{if(box.open)box.close();});
    form.oninput=clearResults;
    form.onreset=()=>{clearResults();queueMicrotask(()=>{clearResults();if(box.open)fields[0].focus();});};
    function draw(p){
        const li=document.createElement('li'), a=document.createElement('a'), who=document.createElement('div');
        const name=document.createElement('strong'), detail=document.createElement('small'), action=document.createElement('b');
        name.textContent=p.name;
        detail.textContent='Nº '+p.id+(p.birth?'  ·  Nascimento '+p.birth.split('-').reverse().join('/'):'');
        action.textContent='Abrir prontuário ↗︎';
        a.href=p.url;a.target='_blank';a.rel='noopener noreferrer';
        a.setAttribute('aria-label','Abrir prontuário de '+p.name+' em nova aba');
        who.append(name,detail);a.append(who,action);li.append(a);list.append(li);
    }
    async function search(n){
        if(submit.disabled)return;
        const data=new FormData(form);
        const formats={cpf:[11,11,'CPF com 11 dígitos'],cns:[15,15,'CNS com 15 dígitos'],phone:[8,13,'Telefone com 8 a 13 dígitos'],patient_id:[1,15,'Número do paciente válido']};
        for(const f of fields){
            const v=f.value.trim();
            if(!v){data.delete(f.name);continue;}
            if(!formats[f.name]){data.set(f.name,v);continue;}
            const [min,max,hint]=formats[f.name], digits=v.replace(/[^0-9]/g,'');
            if(!/^[0-9() +.\-]+$/.test(v)||digits.length<min||digits.length>max||(f.name==='patient_id'&&!/^[1-9][0-9]*$/.test(v))){
                if(f.closest('details'))f.closest('details').open=true;
                f.setCustomValidity('Informe um '+hint+'.');f.reportValidity();return;
            }
            data.set(f.name,digits);
        }
        clearResults();
        const active=req=new AbortController();
        submit.disabled=true;submit.textContent='Buscando…';msg.textContent='Consultando pacientes…';
        data.set('page',String(n));
        try {
            const res=await fetch(form.action,{method:'POST',body:data,signal:active.signal,cache:'no-store',headers:{'Accept':'application/json'}});
            if(req!==active)return;
            if(!res.ok||res.redirected){
                msg.textContent=({401:'Entre novamente no Vitallis.',403:'Sem acesso. Verifique a unidade selecionada.',419:'Sessão expirada. Atualize a página.',422:'Verifique os campos informados.',429:'Aguarde um momento antes de tentar novamente.'})[res.status] || 'Não foi possível consultar. Tente novamente.';
                return;
            }
            const result=await res.json();
            if(req!==active)return;
            page=n;result.items.forEach(draw);
            msg.textContent=result.items.length?'Resultados · Confira o nome e o nascimento antes de abrir.':'Nenhum paciente encontrado. Revise os critérios.';
            nav.hidden=page===1&&!result.more;
            nav.querySelector('span').textContent='Página '+page;
            el('#vqp-prev').disabled=page===1;el('#vqp-next').disabled=!result.more;
            if(list.firstChild && list.firstChild.getBoundingClientRect().bottom>box.getBoundingClientRect().bottom)
                box.scrollTop+=msg.getBoundingClientRect().top-box.getBoundingClientRect().top-16;
        }catch(error){
            if(req===active)msg.textContent='Falha na consulta. Verifique a conexão e tente novamente.';
        }finally{
            if(req===active){req=null;submit.disabled=false;submit.textContent='Pesquisar';}
        }
    }
    form.onsubmit=e=>{e.preventDefault();search(1);};
    el('#vqp-prev').onclick=()=>search(page-1);
    el('#vqp-next').onclick=()=>search(page+1);
})();
</script>
@endif