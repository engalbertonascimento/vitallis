<script>
(function(){
    const root=document.getElementById('vt-medication');if(!root)return;
    const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    // O select nativo continua sendo o único campo enviado ao servidor.
    let pickerSerial=0;
    const pickers=[];
    function enhance(scope){
        for(const box of scope.querySelectorAll('[data-med-search]')){
            if(box.dataset.enhanced)continue;
            const select=box.querySelector('select');if(!select)continue;
            box.dataset.enhanced='1';
            const button=document.createElement('button');
            button.type='button';button.className='vt-picker-button';button.setAttribute('aria-expanded','false');
            const panel=document.createElement('div');panel.className='vt-picker-panel';panel.hidden=true;
            panel.id='vt-pharmacy-picker-'+(++pickerSerial);button.setAttribute('aria-controls',panel.id);
            const search=document.createElement('input');search.type='search';search.placeholder='Pesquisar opções';search.setAttribute('aria-label','Pesquisar '+box.dataset.label);search.className='vt-picker-search';
            const list=document.createElement('div');list.className='vt-picker-list';
            panel.append(search,list);box.append(button,panel);
            select.classList.add('vt-picker-native');select.tabIndex=-1;select.setAttribute('aria-hidden','true');
            function sync(){
                const names=Array.from(select.selectedOptions).filter(o=>o.value).map(o=>o.textContent.trim());
                button.textContent=names.join('; ')||'Selecione';
                button.setAttribute('aria-label',box.dataset.label+': '+button.textContent);
            }
            function render(){
                list.replaceChildren();
                const q=normalize(search.value.trim());
                for(const option of select.options){
                    if(select.multiple&&!option.value)continue;
                    if(option.value&&!normalize(option.textContent).includes(q))continue;
                    const entry=document.createElement('button');entry.type='button';entry.className='vt-picker-option';entry.textContent=option.textContent.trim();entry.disabled=option.disabled;
                    entry.setAttribute('aria-pressed',String(option.selected));
                    entry.addEventListener('click',()=>{
                        if(select.multiple)option.selected=!option.selected;else select.value=option.value;
                        select.dispatchEvent(new Event('change',{bubbles:true}));sync();render();if(!select.multiple)close(true);
                    });list.append(entry);
                }
                if(!list.children.length){const empty=document.createElement('p');empty.textContent='Nenhuma opção encontrada.';empty.className='vt-picker-empty';list.append(empty);}
            }
            function close(focus=false){panel.hidden=true;button.setAttribute('aria-expanded','false');if(focus)button.focus();}
            function open(){for(const p of pickers)if(p.box!==box)p.close();panel.hidden=false;button.setAttribute('aria-expanded','true');search.value='';render();search.focus();}
            pickers.push({box,close});button.addEventListener('click',()=>panel.hidden?open():close());
            search.addEventListener('input',render);
            search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();const first=list.querySelector('button:not(:disabled)');if(first)first.click();}});select.addEventListener('change',sync);
            box.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden){e.preventDefault();close(true);}});
            select.addEventListener('invalid',()=>{if(panel.hidden)open();});
            sync();
        }
    }
    document.addEventListener('click',e=>{for(const p of pickers)if(!p.box.contains(e.target))p.close();});
    enhance(root);
    let seq=Date.now();
    root.addEventListener('click',e=>{
        const add=e.target.closest('[data-med-add]'),remove=e.target.closest('[data-med-remove]');
        if(add){
            const group=add.closest('[data-med-repeat]'),list=group.querySelector('[data-med-rows]');
            if(list.children.length>=40){window.VitallisPharmacyUI.notify('Limite de 40 itens nesta seção.','error',true);return;}
            const tpl=group.querySelector('[data-med-template]');const clone=tpl.content.cloneNode(true);
            for(const el of clone.querySelectorAll('[name]'))el.name=el.name.replace('__ROW__',String(++seq));
            list.appendChild(clone);enhance(list);
            const flag=group.closest('[data-med-section]').querySelector('[data-med-changed]');
            if(flag){flag.disabled=false;flag.value='1';group.closest('[data-med-section]').querySelector('[data-med-pending]')?.removeAttribute('hidden');}
            root.dispatchEvent(new Event('vt-med-updated'));
        }
        if(remove){
            const row=remove.closest('[data-med-row]');
            const panel=row.closest('[data-med-section]');
            const labels={composicao:'princípio ativo',fabricantes:'fabricante',associados:'produto associado'};
            const label=labels[panel.dataset.medSection]||'item';
            window.VitallisPharmacyUI.ask('Remover '+label+'?','A remoção será registrada somente quando você salvar as alterações.','Remover',true).then(ok=>{
                if(!ok||!row.isConnected)return;
                const flag=panel.querySelector('[data-med-changed]');
                if(flag){flag.disabled=false;flag.value='1';panel.querySelector('[data-med-pending]')?.removeAttribute('hidden');}
                row.remove();root.dispatchEvent(new Event('vt-med-updated'));
            });
        }
    });
    function condition(){
        for(const box of root.querySelectorAll('[data-med-dependent]')){
            const select=root.querySelector('[data-med-toggle="'+box.dataset.medDependent+'"]');
            if(!select)continue;
            const show=select.value===(box.dataset.medMatch||'1');
            box.hidden=!show;
            if(box.classList.contains('contents'))box.style.display=show?'contents':'none';
            for(const input of box.querySelectorAll('input,textarea,select'))input.disabled=!show||select.disabled;
        }
    }
    root.addEventListener('change',e=>{if(e.target.matches('[data-med-toggle]'))condition();});
    condition();
    const form=root.querySelector('[data-med-form]');
    const tabs=[...root.querySelectorAll('[data-med-tab]')];
    const panels=[...root.querySelectorAll('[data-med-section]')];
    function activate(key,focus=false){
        if(!tabs.some(t=>t.dataset.medTab===key))key=tabs[0]?.dataset.medTab;
        tabs.forEach(t=>{
            const active=t.dataset.medTab===key;
            t.setAttribute('aria-selected',String(active));t.tabIndex=active?0:-1;
            t.classList.toggle('bg-emerald-700',active);t.classList.toggle('text-white',active);
            t.classList.toggle('text-slate-600',!active);
            if(active&&focus)t.focus();
        });
        panels.forEach(p=>p.hidden=p.dataset.medSection!==key);
        if(form)form.querySelector('[name=active_tab]').value=key;
        for(const p of pickers)p.close();
    }
    tabs.forEach((t,i)=>{
        t.addEventListener('click',()=>activate(t.dataset.medTab));
        t.addEventListener('keydown',e=>{if(!['ArrowRight','ArrowLeft','Home','End'].includes(e.key))return;e.preventDefault();let j=e.key==='Home'?0:e.key==='End'?tabs.length-1:(i+(e.key==='ArrowRight'?1:-1)+tabs.length)%tabs.length;activate(tabs[j].dataset.medTab,true);});
    });
    activate(root.dataset.startTab);
    if(form){
        // Compara os controles atuais com os valores carregados, não apenas eventos de digitação.
        function snapshot(panel){
            const fields=[];
            for(const el of panel.querySelectorAll('input[name],select[name],textarea[name]')){
                if(el.disabled||el.matches('[data-med-changed],.vt-picker-search')||!el.name.startsWith('sections['))continue;
                if((el.type==='checkbox'||el.type==='radio')&&!el.checked)continue;
                const values=el.multiple?[...el.selectedOptions].map(o=>o.value).sort():[el.value];
                fields.push([el.name,values]);
            }
            return JSON.stringify(fields);
        }
        const tracked=panels.filter(p=>p.querySelector('[data-med-changed]'));
        const baseline=new Map(tracked.map(p=>[p,{value:snapshot(p),pending:!p.querySelector('[data-med-changed]').disabled}]));
        function dirty(){return tracked.some(p=>!p.querySelector('[data-med-changed]').disabled);}
        function update(){
            for(const panel of tracked){
                const flag=panel.querySelector('[data-med-changed]'),initial=baseline.get(panel);
                const changed=initial.pending||snapshot(panel)!==initial.value;
                flag.disabled=!changed;
                const note=panel.querySelector('[data-med-pending]');if(note)note.hidden=!changed;
            }
            const hasChanges=dirty(),isNew=root.dataset.isNew==='1';
            root.querySelectorAll('[data-med-transition] button').forEach(b=>{b.disabled=hasChanges;b.title=hasChanges?'Salve as alterações pendentes primeiro.':'';});
            root.querySelectorAll('[data-med-submit]').forEach(b=>{
                b.disabled=b.value==='save'&&!isNew&&!hasChanges;
                b.title=b.disabled?'Nenhuma alteração pendente.':'';
            });
            const note=root.querySelector('[data-med-save-note]');if(note)note.hidden=isNew||hasChanges;
        }
        form.addEventListener('input',e=>{if(!e.target.matches('.vt-picker-search'))update();});
        form.addEventListener('change',e=>{if(!e.target.matches('.vt-picker-search'))update();});
        root.addEventListener('vt-med-updated',update);
        update();
    }
})();
</script>
