{{-- Padrão Vitallis: inclua esta parcial uma vez, fora de qualquer form.
Formulário: data-vit-confirm="Título" data-message="Descrição" data-primary="Ação".
Opcionais: data-person, data-detail, data-danger="1" para ações destrutivas. --}}
@once
<dialog id="vit-confirm" aria-labelledby="vit-confirm-title" aria-describedby="vit-confirm-msg vit-confirm-context">
    <div class="vc-head">
        <span class="vc-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/>
                <path class="vc-ok" d="m8 12 2.7 2.7L16.5 9"/>
                <path class="vc-warning" d="M12 7.5v6m0 3h.01"/>
            </svg>
        </span>
        <h2 id="vit-confirm-title"></h2>
        <button type="button" class="vc-close" aria-label="Fechar" title="Fechar (Esc)">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M6 18 18 6"/></svg>
        </button>
    </div>
    <div class="vc-body">
        <p id="vit-confirm-msg"></p>
        <div id="vit-confirm-context"><strong></strong><span></span></div>
    </div>
    <div class="vc-foot">
        <button type="button" class="vc-back" autofocus>Voltar</button>
        <button type="button" class="vc-primary"></button>
    </div>
</dialog>
<style>
#vit-confirm{position:fixed;inset:0;margin:auto;padding:0;width:min(470px,calc(100vw - 32px));max-width:100%;max-height:90dvh;overflow:auto;background:white;color:#0f172a;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 20px 65px #0f172a38;font-size:14px;line-height:1.5;text-align:left;overflow-wrap:anywhere}
#vit-confirm::backdrop{background:rgba(15,30,43,.39);backdrop-filter:blur(2px)}
html:has(#vit-confirm[open]){overflow:hidden}
#vit-confirm .vc-head,#vit-confirm .vc-foot{display:flex;align-items:center;gap:12px;padding:17px 22px}
#vit-confirm .vc-head{border-bottom:1px solid #e2e8f0}
#vit-confirm h2{margin:0;font-size:18px;line-height:1.3;letter-spacing:-.02em;font-weight:600}
#vit-confirm svg{display:block;width:22px;height:22px}
#vit-confirm .vc-icon,#vit-confirm .vc-close{display:grid;place-items:center;flex:none;width:40px;height:40px;border-radius:12px;color:#047857;background:#d1fae5}
#vit-confirm .vc-close{color:#64748b;border:none;cursor:pointer;margin-left:auto;width:32px;height:32px;background:transparent}
#vit-confirm .vc-close:hover,#vit-confirm .vc-back:hover{background:#f1f5f9}
#vit-confirm .vc-body{padding:20px 22px;color:#475569}
#vit-confirm-msg{margin:0}
#vit-confirm-context{padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-top:15px}
#vit-confirm-context strong{display:block;color:#0f172a;font-weight:600}
#vit-confirm-context span{display:block;color:#64748b;font-size:13px;margin-top:3px}
#vit-confirm .vc-foot{border-top:1px solid #e2e8f0;justify-content:flex-end;flex-wrap:wrap;gap:10px;background:#fff}
#vit-confirm .vc-foot button{cursor:pointer;padding:9px 16px;border-radius:8px;border:1px solid #cbd5e1;color:#334155;background:white;font-size:14px;font-weight:600}
#vit-confirm .vc-foot .vc-primary{background:#047857;color:white;border-color:#047857}
#vit-confirm .vc-primary:hover{background:#065f46}
#vit-confirm[data-danger="1"] .vc-icon{background:#fee2e2;color:#b91c1c}
#vit-confirm[data-danger="1"] .vc-primary{background:#b91c1c;border-color:#b91c1c}
#vit-confirm[data-danger="1"] .vc-primary:hover{background:#991b1b}
#vit-confirm[data-danger="1"] .vc-ok,#vit-confirm:not([data-danger="1"]) .vc-warning{display:none}
#vit-confirm button:focus-visible{outline:2px solid #059669;outline-offset:2px}
#vit-confirm button:disabled{opacity:.65;cursor:wait}
</style>
<script>
(()=>{
 const dialog=document.getElementById('vit-confirm'), find=selector=>dialog.querySelector(selector);
 const primary=find('.vc-primary'), back=find('.vc-back'), close=find('.vc-close');
 let pending=null, focusBack=null, approved=null;
 function fill(d,label,focus){
    dialog.dataset.danger=d.danger||'0';
    find('h2').textContent=d.vitConfirm;
    find('#vit-confirm-msg').textContent=d.message||'Deseja continuar?';
    find('strong').textContent=d.person||'';
    find('#vit-confirm-context span').textContent=d.detail||'';
    find('#vit-confirm-context').hidden=!d.person&&!d.detail;
    primary.textContent=label||d.primary||d.vitConfirm;
    primary.disabled=false;
    focusBack=focus;
    dialog.showModal();back.focus();
 }
 function pendingState(){
    const detail={dirty:false,saving:false};
    window.dispatchEvent(new CustomEvent('vitallis:pending-navigation',{detail}));
    return detail;
 }
 window.VitallisPendingNavigation=pendingState;
 window.VitallisConfirmNavigation=(action,focus=document.activeElement)=>{
    const state=pendingState();
    if(state.saving)return false;
    if(!state.dirty){action();return true;}
    if(dialog.open||pending)return false;
    pending={action};
    fill({vitConfirm:'Alterações não salvas',message:'Existem alterações pendentes. Se continuar, elas serão descartadas.',danger:'1'},'Descartar e continuar',focus);
    return false;
 };
 document.addEventListener('submit',event=>{
    const form=event.target;
    if(!form.matches('form[data-vit-confirm]')||event.defaultPrevented)return;
    if(approved===form){approved=null;return}
    event.preventDefault();
    if(dialog.open||pending)return;
    pending={form,button:event.submitter};
    const popup=form.closest('[popover]');
    const focus=popup?.previousElementSibling||event.submitter||document.activeElement;
    if(popup?.matches(':popover-open'))popup.hidePopover();
    fill(form.dataset,null,focus);
 },true);
 // Somente links normais internos. Guias novas, downloads e links de âncora não descartam o formulário.
 document.addEventListener('click',event=>{
    if(event.defaultPrevented||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
    const link=event.target.closest?.('a[href]');
    if(!link||link.hasAttribute('download')||(link.target&&link.target!=='_self'))return;
    const href=link.getAttribute('href');
    if(!href||href.startsWith('#'))return;
    const url=new URL(link.href,location.href);
    if(url.origin!==location.origin||!['http:','https:'].includes(url.protocol))return;
    if(url.pathname===location.pathname&&url.search===location.search&&url.hash!==location.hash)return;
    const state=pendingState();
    if(!state.dirty&&!state.saving)return;
    event.preventDefault();
    window.VitallisConfirmNavigation(()=>location.assign(url.href),link);
 });
 close.onclick=back.onclick=()=>dialog.close();
 dialog.addEventListener('close',()=>{
    pending=null;approved=null;
    if(focusBack?.isConnected)focusBack.focus({preventScroll:true});
    focusBack=null;
 });
 dialog.addEventListener('click',e=>{
    const b=dialog.getBoundingClientRect();
    if(e.target===dialog&&(e.clientX<b.left||e.clientX>b.right||e.clientY<b.top||e.clientY>b.bottom))dialog.close();
 });
 primary.onclick=()=>{
    if(!pending||primary.disabled)return;
    if(pending.action){
        const action=pending.action;
        // Só a confirmação explícita permite sair sem o alerta nativo.
        primary.disabled=true;
        window.dispatchEvent(new Event('vitallis:navigation-approved'));
        dialog.close();
        action();
        return;
    }
    const {form,button}=pending;
    if(!form.isConnected){dialog.close();return}
    primary.disabled=true;
    approved=form;
    try{form.requestSubmit(button||undefined)}finally{approved=null;dialog.close()}
 };
})();
</script>
@endonce
