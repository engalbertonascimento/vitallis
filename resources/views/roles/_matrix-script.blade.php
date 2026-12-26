<script>
(()=> {
    const root=document.querySelector('.vrp-shell'),matrix=root?.querySelector('[data-vrp-matrix]');
    if(!matrix)return;
    const form=root.querySelector('[data-vrp-form]'), search=matrix.querySelector('[data-vrp-search]');
    const moduleSelect=matrix.querySelector('[data-vrp-modules]'),subSelect=matrix.querySelector('[data-vrp-subtabs]');
    const sections=[...matrix.querySelector('[data-vrp-section-options]').content.querySelectorAll('option')];
    const rows=[...matrix.querySelectorAll('[data-vrp-permission]')];
    const controls=[...matrix.querySelectorAll('[data-vrp-control]')],clear=matrix.querySelector('[data-vrp-clear]');
    const norm=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    moduleSelect.value=[...moduleSelect.options].some(x=>x.value===matrix.dataset.initialModule)?matrix.dataset.initialModule:'';
    const remembered=Object.create(null);let submitting=false,saving=false;
    const submitButton=form?.querySelector('[data-vrp-save]');
    const getValue=el=>el.type==='checkbox'?(el.checked?'1':'0'):el.value;
    function dirty(){
        return controls.filter(el=>getValue(el)!==el.dataset.initial).length;
    }
    function otherDirty(){
        const fields=[...root.querySelectorAll('[data-vrp-detail-control]')];
        return fields.some(el=>!el.disabled&&el.value!==el.dataset.initial);
    }
    function update(){
        for(const row of rows){
            const c=row.querySelector('[data-vrp-control]');
            if(!c)continue;
            const v=getValue(c);
            row.toggleAttribute('data-dirty',v!==c.dataset.initial);
            if(c.tagName==='SELECT'){
                c.dataset.state=v;
                const effect=row.querySelector('[data-vrp-effect]'),allow=v==='inherit'?row.dataset.default==='1':v==='allow';
                if(effect){effect.dataset.state=allow?'allow':'deny';effect.textContent=allow?'Permitido':'Negado';}
            }else{
                const label=row.querySelector('[data-vrp-check-label]');if(label)label.textContent=c.checked?'Permitido':'Negado';
            }
        }
        for(const option of moduleSelect.options){
            if(!option.value)continue;
            const count=rows.filter(r=>r.dataset.module===option.value&&r.hasAttribute('data-dirty')).length;
            option.textContent=option.dataset.label+(count?' · '+count+' alterada(s)':'');
        }
        for(const option of subSelect.options){
            if(!option.value)continue;
            const count=rows.filter(r=>r.dataset.module===moduleSelect.value&&r.dataset.sub===option.value&&r.hasAttribute('data-dirty')).length;
            option.textContent=option.dataset.label+(count?' · '+count+' alterada(s)':'');
        }
        const n=dirty(),pending=root.querySelector('[data-vrp-pending]');
        if(pending){pending.textContent=n?n+' '+(n===1?'permissão alterada':'permissões alteradas'):(otherDirty()?'Alterações não salvas':'Nenhuma alteração pendente');pending.toggleAttribute('data-changed',!!n||otherDirty());}
        if(submitButton)submitButton.disabled=saving||!n;
    }
    function rebuildSections(){
        const active=moduleSelect.value;
        const available=active?sections.filter(o=>o.dataset.parent===active):[];
        // Uma única seção não precisa de uma opção redundante "Todas".
        if(available.length===1){
            subSelect.replaceChildren(available[0].cloneNode(true));
            subSelect.value=available[0].value;
        }else{
            subSelect.replaceChildren(new Option('Todas as funcionalidades',''));
            for(const item of available)subSelect.append(item.cloneNode(true));
            subSelect.value=[...subSelect.options].some(o=>o.value===remembered[active])?remembered[active]:'';
        }
    }
    function filter(reset=true){
        const q=norm(search.value.trim()),searching=!!q,active=moduleSelect.value,sub=subSelect.value;
        clear.hidden=!searching;
        moduleSelect.disabled=searching;
        subSelect.disabled=searching||!active||subSelect.options.length<=1;
        let found=0;
        for(const row of rows){
            const show=searching?norm(row.dataset.search).includes(q):(!active||row.dataset.module===active)&&(!sub||row.dataset.sub===sub);
            row.hidden=!show;
            const path=row.querySelector('[data-vrp-path]');if(path)path.hidden=!(searching||!active||!sub);
            if(show)found++;
        }
        matrix.querySelector('[data-vrp-empty]').hidden=found!==0;
        matrix.querySelector('[data-vrp-count]').textContent=(searching?'Busca em todos os módulos · ':'')+found+' de '+rows.length+' permissões';
        if(reset)matrix.querySelector('[data-vrp-scroll]').scrollTop=0;
    }
    moduleSelect.addEventListener('change',()=>{rebuildSections();filter();update();});
    subSelect.addEventListener('change',()=>{remembered[moduleSelect.value]=subSelect.value;filter();update();});
    search.addEventListener('input',()=>filter());
    search.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault();});
    clear.addEventListener('click',()=>{search.value='';filter();search.focus();});
    const modelDialog=matrix.querySelector('[data-vrp-model-dialog]');
    if(modelDialog){
        const open=matrix.querySelector('[data-vrp-model-open]'),source=modelDialog.querySelector('[data-vrp-model-source]');
        const apply=modelDialog.querySelector('[data-vrp-model-apply]'),info=modelDialog.querySelector('[data-vrp-model-info]');
        const templates=JSON.parse(modelDialog.dataset.templates);
        function compatible(t){
            if(matrix.dataset.mode!=='create')return true; // Servidor já filtrou o contexto fixo.
            const scope=root.querySelector('#vrp-scope').value;
            const network=Number(root.querySelector('#vrp-create-network').value);
            const unit=Number(root.querySelector('#vrp-create-unit').value);
            if(scope!=='global'&&(!network||(scope==='unit'&&!unit)))return false;
            if(t.scope==='global')return true;
            if(scope==='global'||t.network_id!==network)return false;
            return t.scope==='network'||(scope==='unit'&&t.scope==='unit'&&t.unit_id===unit);
        }
        function changes(){
            const selected=templates.find(t=>String(t.id)===source.value&&compatible(t));
            if(!selected)return [];
            const wanted=new Set(selected.allowed.map(String)),result=[];
            for(const control of controls){
                const row=control.closest('[data-vrp-permission]');
                const id=row.dataset.permissionId,allow=wanted.has(id);
                if(control.type==='checkbox'){
                    if(control.checked!==allow)result.push([control,allow]);
                }else{
                    const def=row.dataset.default==='1';
                    const effect=control.value==='inherit'?def:control.value==='allow';
                    if(effect!==allow)result.push([control,def===allow?'inherit':(allow?'allow':'deny')]);
                }
            }
            return result;
        }
        function preview(){
            const n=changes().length;apply.disabled=!n;
            info.textContent=source.value?(n?n+' '+(n===1?'permissão será ajustada':'permissões serão ajustadas')+' no formulário. '+(dirty()?'A cópia pode substituir alterações ainda não salvas. ':'')+'Confira e salve manualmente.':'O formulário já corresponde ao modelo nas permissões editáveis.'):'Selecione uma função de origem.';
        }
        open.addEventListener('click',()=>{
            const available=templates.filter(compatible);
            source.replaceChildren(new Option('Selecione uma função',''));
            for(const t of available)source.append(new Option(t.name+' · '+({global:'Global',network:'Rede',unit:'Unidade'}[t.scope]||t.scope),String(t.id)));
            preview();
            if(!available.length)info.textContent='Nenhuma função compatível. Confira o escopo definido para a nova função.';
            modelDialog.showModal();source.focus();
        });
        modelDialog.querySelectorAll('[data-vrp-model-close]').forEach(b=>b.addEventListener('click',()=>modelDialog.close()));
        source.addEventListener('change',preview);
        apply.addEventListener('click',()=>{
            for(const [control,value] of changes()){
                if(control.type==='checkbox')control.checked=value;else control.value=value;
            }
            update();modelDialog.close();
        });
    }
    root.addEventListener('change',update);root.addEventListener('input',update);
    if(form){
        // O diálogo padrão do Vitallis intercepta a primeira submissão. Só a confirmação efetiva libera a saída.
        form.addEventListener('submit',async e=>{
            if(e.defaultPrevented)return; // o diálogo de confirmação ainda não foi aprovado
            if(!form.hasAttribute('data-vrp-async')){submitting=true;return;}
            e.preventDefault();
            if(saving||!dirty())return;
            const feedback=form.querySelector('[data-vrp-save-feedback]');
            const notify=(message,ok)=>{
                feedback.hidden=false;feedback.textContent=message;
                feedback.style.color=ok?'#047857':'#b91c1c';
            };
            const payload=new FormData(form);
            const savedControls=controls.map(c=>[c,c.disabled]);
            saving=true;for(const [c] of savedControls)c.disabled=true;
            const modelOpen=matrix.querySelector('[data-vrp-model-open]');
            if(modelOpen)modelOpen.disabled=true;
            update();notify('Salvando permissões…',true);
            try{
                const response=await fetch(form.action,{method:'POST',body:payload,credentials:'same-origin',
                    headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},redirect:'error'});
                const data=await response.json();
                if(!response.ok){
                    const detailed=Object.values(data.errors||{}).flat()[0];
                    throw new Error(response.status===409?'A configuração mudou. Reabra a tela antes de salvar.':
                        response.status===403?'Você não tem mais permissão para salvar esta configuração.':
                        response.status===419?'Sua sessão expirou. Entre novamente.':
                        detailed||'Não foi possível salvar as permissões.');
                }
                if(!data.revision||!Array.isArray(data.ids)||!Array.isArray(data.defaults)||!data.overrides)
                    throw new Error('Resposta inesperada. Confira o estado salvo antes de tentar novamente.');
                const ids=rows.map(r=>Number(r.dataset.permissionId));
                if(ids.some(id=>!data.ids.includes(id))||ids.length!==data.ids.length)
                    throw new Error('O catálogo mudou. Reabra a tela para atualizá-lo.');
                const defaults=new Set(data.defaults.map(String));
                for(const row of rows){
                    const id=row.dataset.permissionId;
                    const c=row.querySelector('select[name^="permissions"],input[type="checkbox"][name="permissions[]"]');
                    if(!c)continue;
                    const allowed=defaults.has(id);row.dataset.default=allowed?'1':'0';
                    if(c.type==='checkbox'){
                        c.checked=allowed;c.dataset.initial=allowed?'1':'0';
                        const label=row.querySelector('[data-vrp-check-label]');if(label)label.textContent=allowed?'Permitido':'Negado';
                    }else{
                        c.value=data.overrides[id]||'inherit';c.dataset.initial=c.value;c.dataset.state=c.value;
                        const standard=row.querySelector('.vrp-default-line [data-state]');
                        if(standard){standard.dataset.state=allowed?'allow':'deny';standard.textContent=allowed?'Permitido':'Negado';}
                        const effect=row.querySelector('[data-vrp-effect]'),effective=c.value==='inherit'?allowed:c.value==='allow';
                        if(effect){effect.dataset.state=effective?'allow':'deny';effect.textContent=effective?'Permitido':'Negado';}
                    }
                }
                form.querySelector('[name="revision"]').value=data.revision;
                notify(data.message||'Permissões salvas com sucesso.',true);
            }catch(error){
                notify(error instanceof TypeError?'Não foi possível confirmar a gravação. Confira a conexão e o estado salvo antes de tentar novamente.':error.message,false);
            }finally{
                saving=false;for(const [c,disabled] of savedControls)c.disabled=disabled;
                if(modelOpen)modelOpen.disabled=false;
                update();
            }
        });
        window.addEventListener('vitallis:pending-navigation',e=>{
            e.detail.dirty=e.detail.dirty||!!dirty()||otherDirty();
            e.detail.saving=e.detail.saving||saving;
        });
        window.addEventListener('vitallis:navigation-approved',()=>{submitting=true;});
        window.addEventListener('beforeunload',e=>{if(!submitting&&(saving||dirty()||otherDirty())){e.preventDefault();e.returnValue='';}});
        window.addEventListener('pageshow',()=>{submitting=false;});
    }
    rebuildSections();filter(false);update();
})();
</script>
