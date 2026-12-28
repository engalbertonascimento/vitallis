@php
    $vcOptions = request()->attributes->get('work.options', []);
    $vcCurrent = request()->attributes->get('work.current');
@endphp
<dialog id="vc-dialog" aria-labelledby="vc-title" aria-describedby="vc-intro">
<form method="POST" action="{{ route('context.update') }}">
    @csrf
    @method('PUT')
    <div class="vc-top">
        <span class="vc-icon"><svg viewBox="0 0 24 24" width="21" height="21" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M4 8h16l-4-4M20 16H4l4 4"/></svg></span>
        <div><h2 id="vc-title">Alterar contexto</h2><p id="vc-intro">Escolha onde e com qual função você vai atuar.</p></div>
        <button type="button" class="vc-x" aria-label="Fechar">×</button>
    </div>
    <div class="vc-content">
      <div class="vc-fields">
        <label>Função<select required name="role_id" autofocus></select></label>
        <label>Rede<select required name="network_id"></select></label>
        <label>Unidade<select required name="unit_id"></select></label>
        <label>Setor<select required name="location_id"></select></label>
      </div>
      <p id="vc-hint" role="status"></p>
      <p class="vc-note">Ao aplicar, você voltará ao painel. Salve o que estiver editando antes de trocar.</p>
    </div>
    <div class="vc-actions">
      <button type="button" class="vc-cancel">Cancelar</button>
      <button type="submit" disabled>Aplicar alterações</button>
    </div>
</form>
</dialog>
<style>
#vc-dialog{box-sizing:border-box;position:fixed;inset:0;margin:auto;padding:0;width:min(578px,94vw);max-height:92dvh;border:0;border-radius:17px;color:#152639;background:white;box-shadow:0 22px 80px #0f172a40;font:14px/1.5 system-ui,sans-serif;overflow:auto}
#vc-dialog::backdrop{background:#0f25355c;backdrop-filter:blur(2px)}
#vc-dialog *{box-sizing:border-box}
#vc-dialog :is(h2,p,form){margin:0}
#vc-dialog .vc-top,#vc-dialog .vc-actions{display:flex;gap:12px;align-items:center;padding:20px 24px}
#vc-dialog .vc-top{border-bottom:1px solid #e2e8f0}
#vc-dialog .vc-icon{background:#e1f8ef;color:#047857;display:grid;place-items:center;border-radius:12px;width:42px;height:42px;flex:none}
#vc-dialog h2{font-size:18px;font-weight:650;letter-spacing:-.35px}
#vc-dialog p{font-size:13px;color:#526378}
#vc-dialog .vc-content{padding:22px 24px}
#vc-dialog .vc-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
#vc-dialog label{min-width:0;font-weight:600;font-size:13px;color:#334155}
#vc-dialog select{width:100%;display:block;background:white;border:1px solid #ccd6df;color:#152639;padding:0 9px;border-radius:9px;height:44px;margin-top:6px;font:400 14px system-ui}
#vc-dialog select:disabled{background:#f6f8fa;color:#637285;opacity:1}
#vc-dialog :focus-visible{outline:3px solid #a7f3d0;outline-offset:1px;border-color:#048566}
#vc-dialog #vc-hint{margin:20px 0 12px;padding:11px 14px;border-radius:9px;background:#edf9f4;color:#065f46;font-weight:500}
#vc-dialog .vc-note{font-size:12px}
#vc-dialog .vc-actions{border-top:1px solid #e2e8f0;justify-content:flex-end;background:#f8fafc;padding-block:16px}
#vc-dialog button{cursor:pointer;font:600 13px system-ui;border-radius:9px;border:1px solid #d6dee5;background:white;padding:11px 16px}
#vc-dialog .vc-x{border:0;font:22px system-ui;color:#526378;padding:3px 9px;margin-left:auto}
#vc-dialog button:hover{background:#eef3f6}
#vc-dialog button[type=submit]{background:#047857;border-color:#047857;color:white}
#vc-dialog button[type=submit]:enabled:hover{background:#065f46}
#vc-dialog button:disabled{opacity:.55;cursor:default}
@media(max-width:550px){#vc-dialog .vc-fields{grid-template-columns:1fr;gap:11px}#vc-dialog :is(.vc-actions,.vc-top,.vc-content){padding:15px}#vc-dialog .vc-icon{display:none}#vc-dialog button{padding:11px}}
</style>
<script>
(()=>{
 const rows={{ Illuminate\Support\Js::from($vcOptions) }};
 const current={{ Illuminate\Support\Js::from($vcCurrent) }};
 const dialog=document.getElementById('vc-dialog'), open=document.getElementById('vc-open');
 const inputs=[...dialog.querySelectorAll('select')], save=dialog.querySelector('[type=submit]');
 const hints=['Selecione uma função','Selecione a rede','Selecione a unidade','Selecione o setor'];
 const empty=['','Todas as redes','Todas as unidades','Sem setor vinculado'];
 function render(start=0,initial=false){
   let choices=rows;
   inputs.forEach((field,i)=>{
     const key=field.name;
     if(i>=start){
       const list=new Map(choices.map(r=>[String(r[key]),r[key.replace('_id','_name')] || (i===3 && !r.unit_id?'Acesso global':empty[i])]));
       field.replaceChildren(new Option(hints[i],''));
       for(const [value,label] of list)field.add(new Option(label,value));
       field.disabled=!list.size;
       if(initial && current && list.has(String(current[key])))field.value=String(current[key]);
       else if(list.size===1)field.selectedIndex=1;
     }
     choices=choices.filter(r=>String(r[key])===field.value);
   });
   const target=choices[0];
   const same=current && target && inputs.every(f=>current[f.name]===target[f.name]);
   save.disabled=!target || Boolean(same && document.getElementById('vit-profile'));
   dialog.querySelector('#vc-hint').textContent=!target?'Complete a seleção para continuar.':
     (same?'Atual · ':'')+target.role_name+' · '+(target.unit_name||'Acesso global')+(target.location_name?' · '+target.location_name:'');
 }
 inputs.forEach((field,i)=>field.onchange=()=>render(i+1));
 function show(){const profile=document.getElementById('vit-profile');if(profile)profile.open=false;render(0,true);dialog.showModal();}
 open.addEventListener('click',e=>{e.preventDefault();show()});
 dialog.querySelectorAll('button[type=button]').forEach(b=>b.onclick=()=>dialog.close());
 dialog.onclose=()=> (document.querySelector('#vit-profile summary')||open).focus();
 const contextForm=dialog.querySelector('form');
 let navigationApproved=false;
 const originalText=save.textContent;
 contextForm.addEventListener('submit',event=>{
   if(event.defaultPrevented)return;
   if(!navigationApproved&&window.VitallisPendingNavigation&&window.VitallisConfirmNavigation){
     const state=window.VitallisPendingNavigation();
     if(state.saving){
       event.preventDefault();
       dialog.querySelector('#vc-hint').textContent='Aguarde a gravação terminar antes de alterar o contexto.';
       return;
     }
     if(state.dirty){
       event.preventDefault();
       window.VitallisConfirmNavigation(()=>{
         navigationApproved=true;
         contextForm.requestSubmit(save);
       },save);
       return;
     }
   }
   save.disabled=true;save.textContent='Aplicando…';
 });
 window.addEventListener('pageshow',()=>{
   navigationApproved=false;
   save.textContent=originalText;
   if(dialog.open)render(inputs.length,false);
 });

})();
</script>

@include('partials.vitallis-confirmacao')
