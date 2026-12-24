{{-- Vitallis Farmácia: confirmações e feedback das ações internas. --}}
<div id="vt-pharmacy-feedback" hidden role="status" aria-live="polite" tabindex="-1"
     class="my-2 rounded-lg border px-3 py-2 text-sm"></div>
<form id="vt-pharmacy-ask" hidden data-vit-confirm="Confirmar" novalidate></form>
<style>
#vt-pharmacy-feedback[hidden]{display:none!important}
#vt-pharmacy-feedback[data-tone=info]{border-color:#cddce9;background:#f4f8fb;color:#36506a}
#vt-pharmacy-feedback[data-tone=error]{border-color:#f0c4c0;background:#fff5f4;color:#932c27}
</style>
<script>
(()=>{
    'use strict';
    const box=document.getElementById('vt-pharmacy-feedback');
    const proxy=document.getElementById('vt-pharmacy-ask');
    const root=document.querySelector('.vt-pharmacy-ui');
    if(!box||!proxy||!root)return;
    root.prepend(box);
    let pending=false,leaving=false,catalogDirty=false,transitionDirty=new Set();
    const approved=new WeakSet(),posting=new WeakSet();
    const notify=(message,tone='info',focus=false)=>{
        box.hidden=false;box.dataset.tone=tone;box.textContent=message;
        box.setAttribute('role',tone==='error'?'alert':'status');
        if(focus){box.focus({preventScroll:true});box.scrollIntoView({block:'nearest'});}
    };
    const joint=()=>root.querySelector('[data-med-form]');
    const dirty=()=>catalogDirty||transitionDirty.size>0||!!joint()?.querySelector('[data-med-changed]:not(:disabled)');
    // A confirmação é renderizada pelo componente já utilizado no prontuário.
    // A primeira submissão é bloqueada pelo componente; a segunda é a aprovação.
    function ask(title,message,label,danger=false){
        const dialog=document.getElementById('vit-confirm');
        if(pending||dialog?.open)return Promise.resolve(false);
        if(!dialog||!proxy.requestSubmit){notify('Confirmação indisponível. Atualize a página.','error',true);return Promise.resolve(false);}
        pending=true;
        return new Promise(resolve=>{
            let accepted=false,finished=false;
            const check=e=>{if(!e.defaultPrevented&&dialog.open)accepted=true;e.preventDefault();};
            const finish=()=>{
                if(finished)return;finished=true;pending=false;
                proxy.removeEventListener('submit',check);dialog.removeEventListener('close',finish);
                resolve(accepted);
            };
            Object.assign(proxy.dataset,{vitConfirm:title,message,primary:label,danger:danger?'1':'0'});
            proxy.addEventListener('submit',check);
            dialog.addEventListener('close',finish,{once:true});
            try{proxy.requestSubmit();}catch(e){if(dialog.open)dialog.close();}
            if(!dialog.open){finish();notify('Não foi possível abrir a confirmação. A ação não foi executada.','error',true);}
        });
    }
    window.VitallisPharmacyUI={ask,notify,dirty};
    const track=e=>{
        if(e.target.form?.matches('[data-pharmacy-catalog-edit]'))catalogDirty=true;
        if(e.target.form?.matches('[data-med-transition]')&&e.target.name==='reason'){
            if(e.target.value.trim())transitionDirty.add(e.target.form);else transitionDirty.delete(e.target.form);
        }
    };
    root.addEventListener('input',track);root.addEventListener('change',track);
    const edit=root.querySelector('[data-pharmacy-catalog-edit]');
    if(edit?.dataset.pending==='1')catalogDirty=true;
    for(const f of root.querySelectorAll('[data-med-transition]')){
        if(f.querySelector('[name=reason]')?.value.trim())transitionDirty.add(f);
    }
    const resume=(form,button)=>{
        approved.add(form);
        try{
            form.requestSubmit(button||undefined);
            const dialog=document.getElementById('vit-confirm');
            if(dialog?.open)dialog.addEventListener('close',()=>approved.delete(form),{once:true});
            else approved.delete(form);
        }catch(e){approved.delete(form);notify('Não foi possível continuar. Tente novamente.','error',true);}
    };
    // Registrado antes do modal padrão. A aprovação do proxy libera apenas
    // a ação original, nunca uma URL ou operação diferente.
    document.addEventListener('submit',e=>{
        const form=e.target;
        if(form===proxy||e.defaultPrevented)return;
        if(posting.has(form)){e.preventDefault();return;}
        if(approved.has(form))return;
        if(form.matches('[data-med-form]')){
            const button=e.submitter||root.querySelector('[data-med-submit][value=save]')||root.querySelector('[data-med-submit]');
            if(!button||button.disabled){e.preventDefault();notify('Escolha uma ação disponível.','error',true);return;}
            if(!e.submitter){e.preventDefault();form.requestSubmit(button);return;}
            const intent=button.value;
            if(intent==='save'){form.removeAttribute('data-vit-confirm');return;}
            if(!['submit','validate'].includes(intent)){e.preventDefault();return;}
            const validating=intent==='validate';
            Object.assign(form.dataset,{
                vitConfirm:validating?'Salvar e validar medicamento?':'Enviar medicamento para validação?',
                primary:validating?'Salvar e validar':'Enviar para validação',
                message:validating?'As alterações serão salvas e o medicamento será ativado se todas as regras forem atendidas.':'As alterações serão salvas e encaminhadas para revisão.'
            });
            return;
        }
        if(form.matches('[data-pharmacy-catalog-edit]')){
            const field=[...form.elements].find(el=>el.willValidate&&!el.validity.valid);
            if(field){
                e.preventDefault();
                const label=field.labels?.[0]?.childNodes[0]?.textContent?.trim()||'Campo';
                notify(label+' — '+(field.validationMessage||'Confira o preenchimento.'),'error',true);
                field.focus();return;
            }
        }
        if(form.matches('[data-med-transition]')){
            const reason=form.querySelector('[name=reason]');
            if(reason&&!reason.value.trim()){e.preventDefault();notify('Informe o motivo da alteração de situação.','error',true);reason.focus();return;}
            if(joint()?.querySelector('[data-med-changed]:not(:disabled)')){
                e.preventDefault();notify('Salve as alterações pendentes antes de mudar a situação ou aprovar parâmetros.','error',true);return;
            }
        }
        // Troca de contexto, logout e outros formulários externos ao cadastro.
        if(!root.contains(form)&&dirty()){
            e.preventDefault();const button=e.submitter;
            ask('Sair sem salvar?','As alterações ainda não salvas serão descartadas.','Sair sem salvar',true).then(ok=>{
                if(ok&&form.isConnected)resume(form,button);
            });
        }
    },true);
    // Executa somente depois da confirmação padrão, sem alertas duplicados.
    document.addEventListener('submit',e=>{
        const form=e.target;
        if(form===proxy||e.defaultPrevented)return;
        if(root.contains(form)&&form.method.toLowerCase()==='post'){
            posting.add(form);leaving=true;notify('Enviando dados…');
        }else if(approved.has(form)){leaving=true;}
    });
    document.addEventListener('click',e=>{
        const a=e.target.closest?.('a[href]');
        if(!a||e.defaultPrevented||!dirty()||leaving||e.button!==0||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||a.hasAttribute('download')||(a.target&&a.target!=='_self'))return;
        const url=new URL(a.href,location.href);
        if(url.origin!==location.origin||!['http:','https:'].includes(url.protocol)||a.getAttribute('href').startsWith('#'))return;
        e.preventDefault();
        ask('Sair sem salvar?','As alterações ainda não salvas serão descartadas.','Sair sem salvar',true).then(ok=>{
            if(ok){leaving=true;location.assign(url.href);}
        });
    },true);
    // Fechar/recarregar a aba é controlado pelo navegador; preserva o aviso
    // de segurança apenas quando não houve confirmação de navegação interna.
    window.addEventListener('beforeunload',e=>{if(!leaving&&dirty()){e.preventDefault();e.returnValue='';}});
    window.addEventListener('pageshow',()=>{
        leaving=false;for(const f of document.forms)posting.delete(f);
        if(box.dataset.tone==='info')box.hidden=true;
    });
    if(box.dataset.tone!=='error'&&root.querySelector('[role=alert]'))root.querySelector('[role=alert]').setAttribute('aria-live','assertive');
})();
</script>
@include('partials.vitallis-confirmacao')
