{{-- vt-chart-feedback-v1 --}}
@include('partials.vitallis-confirmacao')
<form id="vt-chart-ask" hidden data-vit-confirm="Confirmar" data-person="{{ $patient->social_name ?: $patient->name }}" data-detail="Paciente nº {{ $patient->id }}">
    <button type="submit">Confirmar</button>
</form>
<div id="vt-chart-response" data-tab="{{ $activeTab }}" class="vt-chart-msg" hidden tabindex="-1" role="status" aria-live="polite"></div>
<style>
#vr .vt-chart-msg:not([hidden]),#vr .pc-success:not(:empty),#vr .pc-error:not(:empty),#vr #vtOutcome .od-msg,#vr #vtFicha .fd-note:not(:empty),#vr #vtFicha .fd-error:not(:empty),#vr #evolutions-root .ev-status[data-saved="true"]:not([hidden]):not(:empty),#vr #evolutions-root .ev-status[data-error="true"]:not([hidden]):not(:empty){
 display:block;box-sizing:border-box;border:1px solid #b7e6d7;border-left:3px solid #059669;background:#edf9f4;color:#075742;font-size:13px;line-height:1.45;border-radius:8px;padding:9px 12px;margin:6px 0;overflow-wrap:anywhere
}
#vr .vt-chart-msg[data-tone="error"]:not([hidden]),#vr .pc-error:not(:empty),#vr #vtFicha .fd-error:not(:empty),#vr #evolutions-root .ev-status[data-error="true"]:not([hidden]):not(:empty),#vr #vtOutcome .od-warn{background:#fff5f4;border-color:#f0c4c0;border-left-color:#bd3d36;color:#932c27}
#vr .vt-chart-msg[data-tone="info"]:not([hidden]){color:#36506a;border-color:#cddce9;border-left-color:#587d9d;background:#f4f8fb}
#vr .vt-chart-msg[hidden]{display:none!important}
#vit-confirm.vt-chart-mode .vc-close{display:none}
#vit-confirm.vt-chart-mode .vc-head h2{font-size:17px;font-weight:650;margin:0}
#vit-confirm.vt-chart-mode .vc-foot .vc-primary{color:#fff}
#vr #vtOutcome #odInterval[hidden]{display:none!important}
</style>
<script>
(()=>{
 'use strict';
 const proxy=document.getElementById('vt-chart-ask'),box=document.getElementById('vt-chart-response');
 const dialog=document.getElementById('vit-confirm'),tab=box.dataset.tab;
 const flash=@json(session('success') ?? session('status') ?? session('vt_saved'));
 const failure=@json(session('error') ?? session('vt_error'));
 const problems=@json($errors->all());
 let pending=false,backTo=null;
 function notify(text,tone='ok',focus=false){
   if(typeof text!=='string'||!text.trim())return;
   box.dataset.tone=tone;box.hidden=false;box.textContent=text;
   box.setAttribute('role',tone==='error'?'alert':'status');
   if(focus){box.focus({preventScroll:true});box.scrollIntoView({block:'nearest'})}
 }
 function ask(title,message,label,danger=false){
   if(pending||dialog?.open)return Promise.resolve(false);
   if(!dialog||typeof dialog.showModal!=='function'||!proxy.requestSubmit){
     notify('Não foi possível abrir a confirmação. Atualize a página antes de continuar.','error',true);
     return Promise.resolve(false);
   }
   pending=true;backTo=document.activeElement;
   return new Promise(resolve=>{
     const back=dialog.querySelector('.vc-back'),prev=back.textContent;
     let accepted=false;
     const check=e=>{const confirmed=!e.defaultPrevented;e.preventDefault();if(confirmed&&dialog.open)accepted=true};
     function finish(){
       proxy.removeEventListener('submit',check);
       dialog.removeEventListener('close',finish);
       dialog.classList.remove('vt-chart-mode');back.textContent=prev;
       pending=false;
       if(backTo?.isConnected)backTo.focus({preventScroll:true});
       resolve(accepted);
     }
     Object.assign(proxy.dataset,{vitConfirm:title,message,primary:label,danger:danger?'1':'0'});
     back.textContent='Cancelar';dialog.classList.add('vt-chart-mode');
     dialog.addEventListener('close',finish,{once:true});proxy.addEventListener('submit',check);
     try{proxy.requestSubmit()}catch(e){if(dialog.open)dialog.close()}
     if(!dialog.open){finish();notify('Confirmação indisponível. A ação não foi enviada.','error',true)}
   });
 }
 const api=window.VtChart={ask,notify,leaving:false,dirty:null};
 function ready(){
    const page=document.querySelector('#vr .vr-page');
    if(!page)return;
    const msg=failure || (problems.length?problems.join(' '):flash);
    if(typeof msg==='string'&&msg.trim()){
       const duplicate=[...document.querySelectorAll('[role="alert"],[role="status"],.pc-error,.pc-success,.text-red-700,.text-emerald-800')].find(el=>el!==box&&!el.hidden&&el.textContent.trim()===msg.trim());
       if(duplicate)duplicate.classList.add('vt-chart-msg');
       const tone=failure||problems.length?'error':'ok';
       if(duplicate)duplicate.dataset.tone=tone;
       else if(!page.querySelector('.pc-error,.od-warn[role="alert"]'))notify(msg,tone);
    }
    const sessionKey='vt-evolution-feedback';
    if(tab==='evolutions'){
       try{
          const saved=JSON.parse(sessionStorage.getItem(sessionKey)||'null');
          sessionStorage.removeItem(sessionKey);
          if(saved&&saved.record===new URL(location.href).searchParams.get('evolution')&&Date.now()-saved.time<20000&&!failure&&!problems.length)
              notify(saved.addendum?'Adendo registrado.':'Evolução concluída.');
       }catch(e){}
    }
    const tracked=new Set(),approved=new WeakSet(),posting=new WeakSet();
    const normal=f=>f instanceof HTMLFormElement&&page.contains(f)&&f.method.toLowerCase()==='post'&&!f.matches('#odForm,#fdForm,.ev-addendum-form')&&!f.closest('#evolutions-root');
    page.addEventListener('input',e=>{if(normal(e.target.form))tracked.add(e.target.form)});
    page.addEventListener('reset',e=>tracked.delete(e.target));
    page.addEventListener('invalid',e=>{
       if(e.target.closest('dialog'))return;
       if(!e.target.form||!page.contains(e.target.form))return;
       const label=e.target.labels?.[0]?.childNodes[0]?.textContent?.trim();
       notify((label?label+' — ':'')+(e.target.validationMessage||'Confira os campos obrigatórios.'),'error');
    },true);
    page.addEventListener('submit',async e=>{
       const f=e.target;
       if(e.defaultPrevented||!normal(f))return;
       if(posting.has(f)){e.preventDefault();return}
       const b=e.submitter;
       const text=b?.textContent?.trim()||'Salvar';
       const inactive=/inativar|inativação/i.test(text)||f.querySelector('input[name="_conditions_form"][value^="inactive-"]');
       const draft=/rascunho/i.test(text)||b?.value==='draft';
       const confirmable=!f.hasAttribute('data-vit-confirm')&&!draft&&(inactive||/concluir|finalizar|assinar/i.test(text)||['nursing','anamnesis','prescriptions','exams'].includes(tab));
       if(confirmable&&!approved.has(f)){
          e.preventDefault();
          const captions={nursing:'Salvar acolhimento',anamnesis:'Salvar anamnese',prescriptions:'Registrar prescrição',exams:'Registrar solicitação de exames'};
          const title=inactive?'Inativar registro':(captions[tab]||text);
          const message=inactive?'O registro ficará inativo e continuará no histórico.': 'Confira os dados antes de registrá-los no prontuário deste paciente.';
          if(await ask(title+'?',message,title,!!inactive) && f.isConnected){
             approved.add(f);
             try{f.requestSubmit(b||undefined)}finally{approved.delete(f)}
          }
          return;
       }
       posting.add(f);tracked.delete(f);
       notify('Enviando dados…','info');
    });
    window.addEventListener('pageshow',e=>{if(e.persisted){api.leaving=false;page.querySelectorAll('form').forEach(f=>posting.delete(f));if(box.dataset.tone==='info')box.hidden=true}});
    document.addEventListener('click',async e=>{
       const a=e.target.closest?.('a[href]');
       if(!a||e.defaultPrevented||a.target&&a.target!=='_self'||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0||a.hasAttribute('download'))return;
       if(a.getAttribute('href').startsWith('#')||a.origin!==location.origin)return;
       const state=api.dirty?.();
       if(!state&&!tracked.size)return;
       e.preventDefault();
       if(state==='busy'){notify('Aguarde a conclusão do salvamento.','info',true);return}
       if(await ask('Sair sem salvar?','As alterações ainda não salvas serão descartadas.','Sair sem salvar',true)){
          api.leaving=true;location.assign(a.href);
       }
    });
    window.addEventListener('beforeunload',e=>{if(!api.leaving&&tracked.size){e.preventDefault();e.returnValue=''}});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
})();
</script>
