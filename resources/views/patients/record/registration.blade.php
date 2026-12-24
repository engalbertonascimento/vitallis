@php
    $fdActor = auth()->user();
    $fdAccess = app(\App\Services\PatientDocumentAccess::class);
    $fdRead = $fdWrite = [];
    $fdTypes = ['administrative'=>'Cadastral','clinical'=>'Clínico'];
    try {
        $fdAccess->context($patient, $fdActor);
        foreach ($fdTypes as $fdKey=>$fdLabel) {
            if ($fdAccess->allows($fdActor,$fdKey,'view')) $fdRead[$fdKey] = $fdLabel;
            if ($fdAccess->allows($fdActor,$fdKey,'create')) $fdWrite[$fdKey] = $fdLabel;
        }
    } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $fdError) {
        if ($fdError->getStatusCode() !== 403) throw $fdError;
    }
    $fdGroups = [
        'Dados pessoais'=>['Nome completo'=>$patient->name,'Nome social'=>$patient->social_name,
            'Data de nascimento'=>$patient->birth_date?->format('d/m/Y'),
            'Sexo'=>['M'=>'Masculino','F'=>'Feminino','male'=>'Masculino','female'=>'Feminino'][($patient->sex ?? '')] ?? $patient->sex,
            'Nome da mãe'=>$patient->mother_name,'Nome do pai'=>$patient->father_name],
        'Documentação'=>['Nº do cadastro'=>$patient->id,'CPF'=>$patient->cpf,'CNS'=>$patient->cns,
            'Situação cadastral'=>$patient->active ? 'Ativo' : 'Inativo'],
        'Contatos'=>['Telefone'=>$patient->phone,'Celular'=>$patient->mobile_phone,'E-mail'=>$patient->email],
        'Endereço'=>['CEP'=>$patient->postal_code,'Logradouro'=>$patient->street,'Número'=>$patient->number,
            'Complemento'=>$patient->complement,'Bairro'=>$patient->district,'Cidade'=>$patient->city,'UF'=>$patient->state],
    ];
@endphp
<style>
#vtFicha,#vtFicha *{box-sizing:border-box}
#vtFicha{color:#243e48;font-size:14px;min-width:0;--green:#047857;--line:#dce6e9;--muted:#526777}
#vtFicha [hidden]{display:none!important}
#vtFicha .fd-head,#vtFicha .fd-foot,#vtFicha .fd-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
#vtFicha .fd-head{padding:14px 20px 10px}
#vtFicha h2,#vtFicha h3,#vtFicha p{margin:0}
#vtFicha h2,#vtFicha h3{font-size:17px;line-height:1.4;font-weight:650;color:#193b39}
#vtFicha .fd-hint,#vtFicha small{font-size:12px;color:var(--muted)}
#vtFicha button{font:inherit;font-weight:600;font-size:13px;cursor:pointer;color:#08634e;background:white;border:1px solid #adcfc5;border-radius:8px;padding:8px 13px;line-height:1.4}
#vtFicha button:hover{background:#edf9f4}
#vtFicha button.fd-main{background:var(--green);color:white;border-color:var(--green)}
#vtFicha button.fd-main:hover{background:#065f46}
#vtFicha button:disabled{opacity:.58;cursor:wait}
#vtFicha :focus-visible{outline:3px solid #25aa89;outline-offset:2px}
#vtFicha .fd-tabs{display:flex;gap:16px;overflow:auto;border-bottom:1px solid var(--line);padding:0 20px}
#vtFicha .fd-tabs button{color:var(--muted);white-space:nowrap;border:0;border-bottom:3px solid transparent;border-radius:0;padding:9px 3px}
#vtFicha .fd-tabs [aria-selected=true]{color:var(--green);border-color:var(--green)}
#vtFicha .fd-grid{display:grid;grid-auto-flow:dense;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px 14px;padding:16px 20px 20px;max-height:clamp(210px,calc(100dvh - 390px),650px);overflow:auto}
#vtFicha .fd-field{grid-column:span 2;min-width:0;display:grid;gap:4px;align-content:start;font-size:12px;font-weight:600;color:#425869}
#vtFicha .fd-wide{grid-column:span 3}
#vtFicha .fd-value{padding:8px 10px;min-height:37px;border:1px solid #dce5e7;border-radius:7px;background:#f5f8f9;color:#465e6b;font-weight:400;font-size:14px;line-height:1.4;overflow-wrap:anywhere;user-select:text}
#vtFicha dialog{position:fixed;inset:0;margin:auto;padding:0;border:1px solid var(--line);border-radius:14px;color:inherit;background:white;box-shadow:0 20px 80px #132d4040;width:min(680px,96vw);max-width:96vw;max-height:92dvh;overflow:auto}
#vtFicha dialog::backdrop{background:#10293480}
#vtFicha #fdHistory{width:min(1160px,96vw)}
#vtFicha .fd-bar{padding:13px 18px;border-bottom:1px solid var(--line);background:white}
#vtFicha .fd-bar>div{min-width:0;flex:1;overflow-wrap:anywhere}
#vtFicha .fd-body{display:grid;grid-template-columns:minmax(230px,29%) 1fr;height:70dvh}
#vtFicha .fd-list{overflow:auto;padding:12px;background:#f7fafb;border-right:1px solid var(--line)}
#vtFicha .fd-list button{display:block;text-align:left;width:100%;margin-bottom:8px;overflow-wrap:anywhere;border-color:var(--line);color:#314954}
#vtFicha .fd-list small{display:block;font-weight:400;margin-top:5px}
#vtFicha .fd-list [aria-pressed=true]{background:#eafff6;border-color:#3cab8c;box-shadow:inset 3px 0 #059669}
#vtFicha .fd-preview{display:flex;align-items:center;justify-content:center;min-width:0;min-height:0;padding:10px;overflow:auto;color:var(--muted);background:#eef3f5;text-align:center}
#vtFicha .fd-preview img{max-width:100%;max-height:100%;object-fit:contain}
#vtFicha .fd-preview iframe{border:0;width:100%;height:100%;background:white}
#vtFicha .fd-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:16px 18px}
#vtFicha .fd-form label{display:grid;gap:5px;font-weight:600;font-size:13px}
#vtFicha .fd-form :is(input,select,textarea){display:block;width:100%;min-width:0;padding:8px;border:1px solid #cbd9dc;background:white;color:#203c47;font:inherit;font-weight:400;border-radius:7px}
#vtFicha .fd-full{grid-column:1/-1}
#vtFicha .fd-foot{justify-content:flex-end;padding:12px 18px;border-top:1px solid var(--line)}
#vtFicha .fd-error{color:#a12424;font-size:13px;overflow-wrap:anywhere}
#vtFicha .fd-note:not(:empty){padding:8px 20px;color:#08634e;background:#edfaf5}
@media(max-width:760px){
#vtFicha .fd-grid{grid-template-columns:repeat(2,minmax(0,1fr));padding:12px;gap:9px;max-height:50dvh}
#vtFicha .fd-field{grid-column:span 1}#vtFicha .fd-wide{grid-column:span 2}
#vtFicha .fd-head{padding:12px}#vtFicha .fd-tabs{padding:0 12px;gap:12px}
#vtFicha .fd-body{grid-template-columns:100%;grid-template-rows:24% 76%;height:72dvh}
#vtFicha .fd-list{display:flex;gap:8px}#vtFicha .fd-list button{flex:0 0 210px;overflow:auto;margin:0}
#vtFicha .fd-form{grid-template-columns:1fr}
}
#vtFicha .fd-form .fd-picker{display:flex;flex-direction:column;align-items:stretch;justify-content:flex-start;min-width:0;gap:5px}
#vtFicha .fd-form .fd-date{align-content:start}
#vtFicha .fd-select{display:flex;align-items:center;justify-content:center;gap:8px;position:relative;min-height:38px;color:#05634f;background:#eaf8f2;border:1px solid #329477;border-radius:7px;font-weight:650;cursor:pointer}
#vtFicha .fd-select:hover{background:#d6f4e7;border-color:#047857}
#vtFicha .fd-select:focus-within{outline:3px solid #25aa89;outline-offset:2px}
#vtFicha .fd-form .fd-select input[type=file]{display:block;position:absolute;inset:0;opacity:0;width:100%;height:100%;padding:0;margin:0;cursor:pointer}
#vtFicha .fd-form .fd-select input[type=file]::file-selector-button{cursor:pointer}
#vtFicha .fd-select svg{width:16px;height:16px;flex:none}
#vtFicha #fdFileState{font-size:12px;line-height:1.35;overflow-wrap:anywhere;font-weight:500;color:#526777}
#vtFicha #fdFileState[data-state=ok]{color:#05634f;font-weight:650}
#vtFicha #fdFileState[data-state=error]{color:#a12424}
</style>
<section id="vtFicha" aria-label="Ficha cadastral">
    <span hidden class="va-rail" aria-hidden="true"></span>
    <div class="fd-head">
        <h2>Ficha cadastral <span class="fd-hint">· Somente leitura</span></h2>
        <div class="fd-foot" style="padding:0;border:0">
        @if($fdRead)
            <button type="button" id="fdView">Visualizar anexos</button>
        @endif
        @if($fdWrite)
            <button type="button" id="fdAdd" class="fd-main">Anexar documento</button>
        @endif
        </div>
    </div>
    <p class="fd-note" role="status" id="fdNotice"></p>
    <div class="fd-tabs" role="tablist" aria-label="Seções do cadastro">
    @foreach($fdGroups as $fdTitle=>$fdFields)
        <button type="button" role="tab" id="fdTab{{ $loop->index }}" aria-controls="fdPanel{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">{{ $fdTitle }}</button>
    @endforeach
    </div>
    @foreach($fdGroups as $fdTitle=>$fdFields)
        <div class="fd-grid" role="tabpanel" tabindex="0" id="fdPanel{{ $loop->index }}" aria-labelledby="fdTab{{ $loop->index }}" @if(!$loop->first) hidden @endif>
        @foreach($fdFields as $fdName=>$fdValue)
            <div class="fd-field {{ in_array($fdName,['Nome completo','Nome social','Nome da mãe','Nome do pai','E-mail','Logradouro','Complemento','Cidade','Data de nascimento','Sexo']) ? 'fd-wide' : '' }}">
                <span>{{ $fdName }}</span><div class="fd-value">{{ filled($fdValue) ? $fdValue : 'Não informado' }}</div>
            </div>
        @endforeach
        </div>
    @endforeach
    @if($fdRead)
    <dialog id="fdHistory" aria-labelledby="fdHistoryTitle" data-list="{{ route('patients.documents.index',['patient'=>$patient->id],false) }}" data-show="{{ route('patients.documents.show',['patient'=>$patient->id,'document'=>'__ID__'],false) }}">
        <div class="fd-bar"><div><h3 id="fdHistoryTitle">Anexos do paciente</h3><small>{{ $patient->social_name ?: $patient->name }} · Nº {{ $patient->id }}</small></div><button type="button" data-dismiss>Fechar</button></div>
        <div class="fd-body"><div class="fd-list" id="fdList" aria-label="Histórico de anexos"></div><div class="fd-preview" id="fdPreview" role="status"></div></div>
    </dialog>
    @endif
    @if($fdWrite)
    <dialog id="fdUpload" aria-labelledby="fdUploadTitle">
        <div class="fd-bar"><div><h3 id="fdUploadTitle">Anexar documento</h3><small>{{ $patient->social_name ?: $patient->name }} · Nº {{ $patient->id }}</small></div></div>
        <form id="fdForm" method="post" enctype="multipart/form-data" action="{{ route('patients.documents.store',['patient'=>$patient->id],false) }}">
            @csrf
            <div class="fd-form">
                <label>Classificação<select name="classification" required>
                    @if(count($fdWrite)>1)<option value="">Selecione a classificação</option>@endif
                    @foreach($fdWrite as $fdKey=>$fdLabel)<option value="{{ $fdKey }}">{{ $fdLabel }}</option>@endforeach
                </select></label>
                <label>Tipo de documento<input name="category" required maxlength="80" placeholder="Ex.: RG, CPF ou comprovante de residência"></label>
                <label class="fd-full">Título<input name="title" required maxlength="180" placeholder="Ex.: RG – frente e verso"></label>
                <label class="fd-date">Data do documento (opcional)<input type="date" name="document_date"><small>Data de emissão, se constar no documento.</small></label>
                @php
                    $vtFileLimit = min(10485760, ini_parse_quantity(ini_get('upload_max_filesize')) ?: PHP_INT_MAX, ini_parse_quantity(ini_get('post_max_size')) ?: PHP_INT_MAX);
                    $vtFileLimitText = rtrim(rtrim(number_format($vtFileLimit/1048576,2,',',''),'0'),',');
                @endphp
                <div class="fd-picker">
                    <label for="fdFileInput">Arquivo a anexar</label>
                    <div class="fd-select">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5 12 20.5a6 6 0 0 1-8.5-8.5L13 2.5a4 4 0 0 1 5.7 5.7l-9.5 9.5a2 2 0 0 1-2.8-2.8l8.9-8.9"/></svg>
                        <span id="fdFileAction">Selecionar arquivo</span>
                        <input id="fdFileInput" type="file" name="file" required accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" data-limit="{{ $vtFileLimit }}" aria-labelledby="fdFileAction" aria-describedby="fdFileState fdFileHelp">
                    </div>
                    <span id="fdFileState" role="status">Nenhum arquivo selecionado</span>
                    <small id="fdFileHelp">PDF, JPG ou PNG · Até {{ $vtFileLimitText }} MB</small>
                </div>
                <label class="fd-full">Observações (opcional)<textarea name="description" rows="2" maxlength="2000" placeholder="Ex.: Frente e verso estão no mesmo PDF."></textarea></label>
                <p class="fd-error fd-full" role="alert" id="fdError"></p>
            </div>
            <div class="fd-foot"><button type="button" data-dismiss>Cancelar</button><button type="submit" class="fd-main">Anexar documento</button></div>
        </form>
    </dialog>
    @endif
</section>
<script>
(()=>{
 const root=document.getElementById('vtFicha');
 if(!root||root.dataset.ready)return;
 root.dataset.ready='1';
 const get=id=>root.querySelector('#'+id),tabs=[...root.querySelectorAll('[role=tab]')];
 function choose(active){
   for(const t of tabs){
     const on=t===active;
     t.setAttribute('aria-selected',String(on)); t.tabIndex=on?0:-1;
     get(t.getAttribute('aria-controls')).hidden=!on;
   }
 }
 tabs.forEach((t,i)=>{
   t.onclick=()=>choose(t);
   t.onkeydown=e=>{
     const n=tabs.length,j={ArrowRight:(i+1)%n,ArrowLeft:(i+n-1)%n,Home:0,End:n-1}[e.key];
     if(j===undefined)return;
     e.preventDefault();choose(tabs[j]);tabs[j].focus();
   };
 });
 const history=get('fdHistory'),list=get('fdList'),pane=get('fdPreview'),upload=get('fdUpload'),form=get('fdForm');
 root.querySelectorAll('[data-dismiss]').forEach(btn=>btn.onclick=()=>btn.closest('dialog').close());
 let session,preview,objectUrl;
 const say=(el,msg)=>el.replaceChildren(document.createTextNode(msg));
 const button=(title,click)=>{const b=document.createElement('button');b.type='button';b.textContent=title;b.onclick=click;return b};
 function clearPreview(){
   preview?.abort();pane.replaceChildren();
   if(objectUrl)URL.revokeObjectURL(objectUrl);
   objectUrl=null;
 }
 async function request(url,opts={}){
   const r=await fetch(url,{credentials:'same-origin',cache:'no-store',redirect:'error',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},...opts});
   if(r.ok)return r;
   let msg=({403:'Acesso não autorizado neste contexto.',404:'Documento indisponível.',409:'Não foi possível confirmar a integridade do arquivo.',413:'O arquivo ultrapassa o limite do servidor.',419:'Sessão expirada. Atualize a página.',401:'Entre novamente no sistema.'})[r.status];
   if(r.status===422){
     const data=await r.json().catch(()=>({}));
     msg=Object.values(data.errors||{}).flat().join(' ')||'Confira os campos e o arquivo.';
   }
   throw new Error(msg||'Não foi possível concluir a solicitação.');
 }
 async function show(doc,btn){
   clearPreview();preview=new AbortController();const {signal}=preview;
   list.querySelectorAll('[aria-pressed]').forEach(b=>b.setAttribute('aria-pressed',String(b===btn)));
   say(pane,'Abrindo documento…');
   try{
     const r=await request(history.dataset.show.replace('__ID__',String(doc.id)),{signal});
     const blob=await r.blob();if(signal.aborted)return;
     if(!['application/pdf','image/png','image/jpeg'].includes(blob.type))throw new Error();
     const pdf=blob.type==='application/pdf',el=document.createElement(pdf?'iframe':'img');
     objectUrl=URL.createObjectURL(blob);el.title=doc.title;
     if(pdf)el.setAttribute('referrerpolicy','no-referrer');
     else el.alt=doc.title;
     el.onerror=()=>{if(!signal.aborted)say(pane,'Não foi possível exibir o arquivo neste navegador.')};
     el.src=objectUrl+(pdf?'#toolbar=0':'');pane.replaceChildren(el);
   }catch(e){if(!signal.aborted)say(pane,e.message||'Falha ao abrir anexo.')}
 }
 async function load(page,signal){
   const more=button('Carregando…',null);more.disabled=true;list.append(more);
   try{
     const r=await request(history.dataset.list+'?page='+page,{signal}),result=await r.json();
     if(signal.aborted)return;
     if(!Array.isArray(result.data))throw new Error();
     more.remove();
     if(!result.data.length&&page===1){say(pane,'Nenhum anexo disponível para consulta.');return}
     for(const doc of result.data){
       const b=button(doc.title,()=>show(doc,b)),sub=document.createElement('small');
       const date=(doc.document_date||doc.created_at||'').slice(0,10).split('-').reverse().join('/');
       sub.textContent=[doc.classification==='clinical'?'Clínico':'Cadastral',doc.category,date].filter(Boolean).join(' · ');
       b.append(sub);b.setAttribute('aria-pressed','false');list.append(b);
     }
     if(result.next_page_url)list.append(button('Ver mais',e=>{e.currentTarget.remove();load(page+1,signal)}));
   }catch(e){
     if(signal.aborted)return;
     more.remove();if(page===1)say(pane,e.message||'Falha ao consultar anexos.');
     list.append(button('Tentar novamente',e=>{e.currentTarget.remove();load(page,signal)}));
   }
 }
 if(history){
   get('fdView').onclick=()=>{
     session=new AbortController();list.replaceChildren();say(pane,'Selecione um anexo para visualizar.');
     history.showModal();load(1,session.signal);
   };
   history.onclose=()=>{session?.abort();clearPreview();list.replaceChildren()};
 }
 if(upload){
   const picker=get('fdFileInput'), state=get('fdFileState'), action=get('fdFileAction');
   function renderFile(file){
     const limit=Number(picker.dataset.limit);
     let error='';
     if(file && (!file.size || !/[.](pdf|jpe?g|png)$/i.test(file.name)))error='Escolha um PDF, JPG ou PNG válido.';
     else if(file && file.size>limit)error='O arquivo excede o tamanho permitido.';
     picker.setCustomValidity(error);
     state.dataset.state=error?'error':file?'ok':'';
     action.textContent=file?'Trocar arquivo':'Selecionar arquivo';
     state.textContent=file ? file.name+' · '+(error||'Pronto para anexar') : 'Nenhum arquivo selecionado';
   }
   picker.addEventListener('change',()=>renderFile(picker.files[0]));
   form.addEventListener('reset',()=>renderFile(null));
   let busy=false;
   get('fdAdd').onclick=()=>{say(get('fdNotice'),'');say(get('fdError'),'');upload.showModal()};
   upload.oncancel=e=>{if(busy)e.preventDefault()};
   upload.onclose=()=>form.reset();
   form.onsubmit=async e=>{
     e.preventDefault();if(busy)return;
     const err=get('fdError'),file=form.elements.namedItem('file').files[0];
     if(!file||!file.size||file.size>10485760||!/[.](pdf|jpe?g|png)$/i.test(file.name)){
       say(err,'Escolha um PDF, JPG ou PNG válido de até 10 MB.');return;
     }
     const data=new FormData(form);
     busy=true;say(err,'');const submit=form.querySelector('[type=submit]');
     upload.setAttribute('aria-busy','true');submit.textContent='Anexando…';upload.querySelectorAll('button,input,select,textarea').forEach(b=>b.disabled=true);
     try{
       const r=await request(form.action,{method:'POST',body:data});
       if(r.status!==201)throw new Error('Envio sem confirmação. Confira o histórico antes de repetir.');
       upload.close();say(get('fdNotice'),'Documento anexado com sucesso.');
       // vitallis-registration-counter-v1
       const readableKinds = @json($vtReadableDocs ?? []);
       if (readableKinds.includes(data.get('classification'))) {
         const tab = document.querySelector('#vr .vr-tabs a[aria-current="page"]');
         if (tab && new URL(tab.href).searchParams.get('tab')==='registration') {
           tab.textContent=tab.textContent.replace(/\((\d+)\)\s*$/,(_,n)=>'('+(Number(n)+1)+')');
         }
       }
     }catch(error){say(err,error instanceof TypeError?'Envio sem confirmação. Confira o histórico antes de repetir.':error.message)}
     finally{busy=false;upload.removeAttribute('aria-busy');submit.textContent='Anexar documento';upload.querySelectorAll('button,input,select,textarea').forEach(b=>b.disabled=false)}
   };
 }
})();
</script>
