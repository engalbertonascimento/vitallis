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
    const remembered=Object.create(null);let submitting=false;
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
        if(submitButton)submitButton.disabled=!n;
    }
    function rebuildSections(){
        const active=moduleSelect.value;
        subSelect.replaceChildren(new Option('Todas as funcionalidades',''));
        if(active)for(const item of sections.filter(o=>o.dataset.parent===active))subSelect.append(item.cloneNode(true));
        subSelect.value=[...subSelect.options].some(o=>o.value===remembered[active])?remembered[active]:'';
    }
    function filter(reset=true){
        const q=norm(search.value.trim()),searching=!!q,active=moduleSelect.value,sub=subSelect.value;
        clear.hidden=!searching;
        moduleSelect.disabled=searching;
        subSelect.disabled=searching||!active;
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
        form.addEventListener('submit',e=>{if(!e.defaultPrevented)submitting=true;});
        window.addEventListener('beforeunload',e=>{if(!submitting&&(dirty()||otherDirty())){e.preventDefault();e.returnValue='';}});
        window.addEventListener('pageshow',()=>{submitting=false;});
    }
    rebuildSections();filter(false);update();
})();
</script>
