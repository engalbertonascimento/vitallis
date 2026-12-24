@php
    $examples = [
        'social_name'=>'Ex.: Ana', 'cpf'=>'Ex.: 000.000.000-00', 'rg'=>'Ex.: 12.345.678-9',
        'sex'=>'Ex.: Feminino', 'phone'=>'Ex.: (71) 3000-0000', 'mobile_phone'=>'Ex.: (71) 90000-0000',
        'postal_code'=>'Ex.: 40000-000', 'street'=>'Ex.: Avenida Sete de Setembro', 'number'=>'Ex.: 125',
        'complement'=>'Ex.: Bloco B, apto. 302', 'district'=>'Ex.: Centro', 'city'=>'Ex.: Salvador', 'state'=>'Ex.: BA',
    ];
    $editing = $user !== null;
    $profile = old('profile', $user?->profile?->toArray() ?? []);
    $initialLinks = old('links', old('_form_present') ? [] : ($links ?: [['role_id'=>'','network_id'=>'','unit_id'=>'']]));
    $initialRegistrations = old('registrations', old('_form_present') ? [] : ($user?->professionalRegistrations?->toArray() ?? []));
    $initialContracts = old('contracts', old('_form_present') ? [] : ($user?->professionalContracts?->toArray() ?? []));
    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100';
    $labelClass = 'mb-1.5 block text-sm font-medium text-slate-700';
@endphp
<div class="w-full space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('users.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">← Voltar para usuários</a>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? $user->name : 'Cadastrar usuário' }}</h1>
        </div>
        @if($editing)
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $user->active ? 'Usuário ativo' : 'Usuário inativo' }}</span>
        @endif
    </div>

    <style>
    .vit-notice{position:fixed;z-index:9999;right:1rem;top:1rem;width:min(26rem,calc(100vw - 2rem));border:1px solid #fca5a5;border-radius:12px;display:flex;gap:12px;align-items:center;padding:14px 16px;background:#fff1f2;color:#991b1b;box-shadow:0 6px 22px #0002;font-size:14px}
    .vit-notice button{margin-left:auto;font-size:22px;padding:0 6px}
    .vit-hint{display:block;color:#b91c1c;font-size:13px;margin-top:5px}
    #vitallis-user-form [aria-invalid=true],#reset-dialog [aria-invalid=true]{border-color:#dc2626!important;outline:1px solid #dc2626;scroll-margin:100px}
    #vitallis-user-form [data-pending]{color:#991b1b;background:#fff1f2}
    #vitallis-user-form [data-pending]::after{content:attr(data-pending);display:inline-block;background:#b91c1c;color:white;border-radius:16px;padding:1px 6px;font-size:12px;margin-left:6px}
    #vitallis-user-form [data-pending][aria-selected=true]{box-shadow:inset 0 -3px #b91c1c}
    </style>
    <noscript>Ative o JavaScript para preencher os vínculos e salvar o cadastro.</noscript>
    <form id="vitallis-user-form" method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="rounded-xl border border-slate-200 bg-white shadow-sm" novalidate>
        @csrf
        @if($editing) @method('PUT') @endif
        <input type="hidden" name="_form_present" value="1">
        <div class="sticky top-0 z-10 flex flex-wrap gap-1 rounded-t-xl border-b border-slate-200 bg-white px-4 py-2" role="tablist" aria-label="Cadastro de usuário">
            @foreach(['personal'=>'Dados pessoais','links'=>'Vínculos de acesso','professional'=>'Dados profissionais','contracts'=>'Contratos','security'=>'Segurança'] as $key=>$label)
                <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="false" data-tab="{{ $key }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">{{ $label }}</button>
            @endforeach
        </div>
        <section id="panel-personal" role="tabpanel" aria-labelledby="tab-personal" data-panel="personal" class="p-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="name" class="{{ $labelClass }}">Nome completo *</label>
                    <input class="{{ $inputClass }}" id="name" name="name" placeholder="Ex.: Ana Paula Santos" maxlength="255" value="{{ old('name',$user?->name) }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="{{ $labelClass }}">E-mail de acesso *</label>
                    <input class="{{ $inputClass }}" id="email" type="email" name="email" placeholder="Ex.: ana.santos@example.com" maxlength="255" value="{{ old('email',$user?->email) }}">
                </div>
                @foreach(['social_name'=>['Nome social','text',255],'cpf'=>['CPF','text',14],'rg'=>['RG','text',30],'birth_date'=>['Nascimento','date',10],'sex'=>['Sexo','text',30],'phone'=>['Telefone','tel',20],'mobile_phone'=>['Celular','tel',20],'postal_code'=>['CEP','text',9],'street'=>['Logradouro','text',255],'number'=>['Número','text',20],'complement'=>['Complemento','text',255],'district'=>['Bairro','text',100],'city'=>['Cidade','text',100],'state'=>['UF','text',2]] as $field=>$meta)
                    <div><label for="profile-{{ $field }}" class="{{ $labelClass }}">{{ $meta[0] }}</label>
                    <input id="profile-{{ $field }}" placeholder="{{ $examples[$field] ?? '' }}" name="profile[{{ $field }}]" type="{{ $meta[1] }}" maxlength="{{ $meta[2] }}" class="{{ $inputClass }}" value="{{ $field === 'birth_date' ? substr((string)($profile[$field]??''),0,10) : ($profile[$field]??'') }}"></div>
                @endforeach
            </div>
        </section>
        <section id="panel-links" role="tabpanel" aria-labelledby="tab-links" data-panel="links" hidden class="p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-slate-600">A função define o acesso; rede e unidade delimitam a atuação.</p>
                <button type="button" id="add-link" class="rounded-lg border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">+ Adicionar vínculo</button>
            </div>
            <div id="link-rows" class="space-y-3"></div>
        </section>
        <section id="panel-professional" role="tabpanel" aria-labelledby="tab-professional" data-panel="professional" hidden class="p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <p id="professional-required" class="text-sm text-slate-600"></p>
                <button type="button" id="add-registration" class="rounded-lg border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">+ Registro profissional</button>
            </div>
            <div id="registration-rows" class="space-y-3"></div>
        </section>
        <section id="panel-contracts" role="tabpanel" aria-labelledby="tab-contracts" data-panel="contracts" hidden class="p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-slate-600">Contratos são independentes dos acessos ao sistema.</p>
                <button type="button" id="add-contract" class="rounded-lg border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">+ Contrato</button>
            </div>
            <div id="contract-rows" class="space-y-3"></div>
        </section>
        <section id="panel-security" role="tabpanel" aria-labelledby="tab-security" data-panel="security" hidden class="p-5">
            @if(!$editing)
                <p class="mb-3 text-sm text-slate-600">A senha inicial será temporária, válida por 24 horas e exigirá troca no próximo acesso.</p>
                <label class="{{ $labelClass }}" for="password_mode">Definição da senha</label>
                <select id="password_mode" name="password_mode" class="{{ $inputClass }}">
                    <option value="automatic" @selected(old('password_mode','automatic')==='automatic')>Gerar automaticamente</option>
                    <option value="manual" @selected(old('password_mode')==='manual')>Definir manualmente</option>
                </select>
                <div id="manual-password" class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2" hidden>
                    <div><label for="password" class="{{ $labelClass }}">Senha temporária (12 ou mais caracteres)</label><input id="password" type="password" name="password" placeholder="Use pelo menos 12 caracteres" autocomplete="new-password" class="{{ $inputClass }}"></div>
                    <div><label for="password_confirmation" class="{{ $labelClass }}">Confirmar senha</label><input id="password_confirmation" type="password" name="password_confirmation" placeholder="Repita a senha temporária" autocomplete="new-password" class="{{ $inputClass }}"></div>
                </div>
            @else
                <p class="text-sm text-slate-600">A edição cadastral não altera a senha atual.</p>
                <p class="mt-2 text-sm font-medium text-slate-800">{{ $user->must_change_password ? 'Troca de senha pendente' : 'Senha definitiva' }}</p>
                @if($globalAdmin && auth()->id() !== $user->id)
                    <button type="button" id="open-reset" class="mt-4 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Redefinir senha</button>
                @elseif(auth()->id() === $user->id)
                    <a href="{{ route('password.change') }}" class="mt-3 inline-block text-sm font-medium text-emerald-700">Alterar minha senha</a>
                @else
                    <p class="mt-3 text-sm text-slate-500">Solicite a redefinição ao administrador global.</p>
                @endif
            @endif
        </section>
        <div class="sticky bottom-0 z-10 flex flex-wrap justify-end gap-3 rounded-b-xl border-t border-slate-200 bg-slate-50 p-3">
            <a href="{{ route('users.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Cancelar</a>
            <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">{{ $editing ? 'Salvar alterações' : 'Cadastrar usuário' }}</button>
        </div>
    </form>
    @if($editing && $globalAdmin && auth()->id() !== $user->id)
    <dialog id="reset-dialog" class="m-auto w-full max-w-xl rounded-xl border border-slate-300 bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ route('users.reset-password',$user) }}" class="space-y-4">
            @csrf
            <h2 class="text-lg font-semibold text-slate-900">Redefinir senha de {{ $user->name }}</h2>
            <p class="text-sm text-slate-600">A senha atual será substituída e as sessões anteriores serão encerradas.</p>
            <label class="{{ $labelClass }}" for="reset-mode">Método</label>
            <select id="reset-mode" name="password_mode" class="{{ $inputClass }}"><option value="automatic">Gerar automaticamente</option><option value="manual" @selected(old('password_mode')==='manual')>Definir manualmente</option></select>
            <div id="reset-manual" hidden class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div><label class="{{ $labelClass }}" for="reset-password">Senha temporária</label><input id="reset-password" name="password" placeholder="Use pelo menos 12 caracteres" type="password" autocomplete="new-password" class="{{ $inputClass }}"></div>
                <div><label class="{{ $labelClass }}" for="reset-confirm">Confirmar senha</label><input id="reset-confirm" name="password_confirmation" placeholder="Repita a senha temporária" type="password" autocomplete="new-password" class="{{ $inputClass }}"></div>
            </div>
            <label class="{{ $labelClass }}" for="reset-reason">Motivo *</label>
            <textarea id="reset-reason" name="reason" placeholder="Ex.: Usuário esqueceu a senha e solicitou a redefinição." required minlength="5" maxlength="1000" class="{{ $inputClass }}">{{ old('reason') }}</textarea>
            <div class="flex justify-end gap-3"><button type="button" id="cancel-reset" class="rounded-lg border px-4 py-2 text-sm">Cancelar</button><button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Confirmar redefinição</button></div>
        </form>
    </dialog>
    @endif
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const roles = @js($roles);
    const networks = @js($networks);
    const units = @js($units);
    const specialties = @js($specialties);
    const initialLinks = @js(array_values(is_array($initialLinks) ? $initialLinks : []));
    const initialRegs = @js(array_values(is_array($initialRegistrations) ? $initialRegistrations : []));
    const initialContracts = @js(array_values(is_array($initialContracts) ? $initialContracts : []));
    const messages = @js($errors->getMessages()); const errors = Object.keys(messages);
    const inputClass = @js($inputClass);
    const labelClass = @js($labelClass);
    const find = id => document.getElementById(id);
    const el = (tag, className, text) => { const node=document.createElement(tag); node.className=className||''; if(text!==undefined)node.textContent=text; return node; };
    const selectOptions=(node, options, value, empty='Selecione')=>{
        node.replaceChildren();
        if(empty!==null) node.add(new Option(empty,''));
        options.forEach(item=>node.add(new Option(item.name,String(item.id))));
        if(value!==null&&value!==undefined&&String(value)!==''&&!options.some(o=>String(o.id)===String(value)))node.add(new Option('Indisponível (#'+String(value)+')',String(value)));
        node.value=value==null?'':String(value);
        if(node.selectedIndex<0&&empty===null)node.selectedIndex=0;
    };
    const examples = {
        council: 'Ex.: CRM ou COREN', registration_number: 'Ex.: 12345',
        professional_category: 'Ex.: Médico(a) ou enfermeiro(a)', rqe: 'Ex.: 12345',
        employee_number: 'Ex.: 000123', job_title: 'Ex.: Médico(a) clínico(a)',
        cbo: 'Ex.: 225125', cnpj: 'Ex.: 12345678000195', legal_name: 'Ex.: Clínica Exemplo Ltda.'
    };
    function field(parent,label,name,value='',type='text',options=null,empty='Selecione'){
        const wrap=el('div'); const caption=el('label',labelClass,label);
        const node=el(options?'select':type==='textarea'?'textarea':'input',inputClass);
        node.name=name; node.id=name.replace(/[^a-zA-Z0-9_-]/g,'-'); caption.htmlFor=node.id;
        if(options) selectOptions(node,options,value,empty);
        else { if(type!=='textarea') node.type=type; node.value=value==null?'':type==='date'?String(value).slice(0,10):String(value); }
        if (!options && type !== 'date') {
            const key = name.split('[').pop().slice(0,-1);
            node.placeholder = key === 'notes'
                ? (name.startsWith('contracts') ? 'Ex.: Plantões aos sábados.' :
                   name.includes('[specialties]') ? 'Ex.: Atendimento ambulatorial.' : 'Ex.: Registro em renovação.')
                : (examples[key] || '');
        }
        wrap.append(caption,node); parent.append(wrap); return node;
    }
    function hidden(parent,name,value){if(value===undefined||value===null||value==='')return; const n=el('input');n.type='hidden';n.name=name;n.value=value;parent.append(n);}
    function row(parent,title,afterRemove=()=>{}){
        const outer=el('div','rounded-lg border border-slate-200 bg-slate-50 p-3');
        const header=el('div','mb-3 flex items-center justify-between gap-2');
        const remove=el('button','text-sm font-medium text-red-700 hover:underline','Remover');remove.type='button';
        remove.onclick=()=>{outer.remove();afterRemove();};header.append(el('h3','text-sm font-semibold text-slate-800',title),remove);
        const grid=el('div','grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4');
        outer.append(header,grid);parent.append(outer);return {outer,grid};
    }
    const activeOptions=[{id:'1',name:'Ativo'},{id:'0',name:'Inativo'}];
    const primaryOptions=[{id:'1',name:'Sim'},{id:'0',name:'Não'}];
    const uf='AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'.split(' ').map(x=>({id:x,name:x}));
    const contractTypes=[['clt','CLT'],['pj','Pessoa jurídica'],['statutory','Estatutário'],['autonomous','Autônomo'],['temporary','Temporário'],['internship','Estágio'],['outsourced','Terceirizado'],['other','Outros']].map(([id,name])=>({id,name}));
    function asBool(value,fallback=true){return value===undefined||value===null?(fallback?'1':'0'):(value===true||value===1||value==='1'?'1':'0');}
    function context(grid,prefix,networkId,unitId){
        const n=field(grid,'Rede',prefix+'[network_id]',networkId,'text',networks);
        const u=field(grid,'Unidade',prefix+'[unit_id]',unitId,'text',[],'Toda a rede');
        const sync=(value)=>selectOptions(u,units.filter(x=>String(x.network_id)===n.value),value,'Toda a rede');
        n.addEventListener('change',()=>sync(''));sync(unitId);
        return {n,u,sync};
    }
    let linkCounter=0, regCounter=0, contractCounter=0;
    const selectedSlugs=()=>Array.from(find('link-rows').querySelectorAll('select[data-role]')).map(n=>roles.find(r=>String(r.id)===n.value)?.slug);
    function updateRequirement(){
        const slugs=selectedSlugs();const required=[];
        if(slugs.includes('doctor'))required.push('CRM');
        if(slugs.includes('nursing'))required.push('COREN');
        find('professional-required').textContent=required.length?'Registros obrigatórios para as funções selecionadas: '+required.join(', ')+'.':'Cadastre os registros quando aplicáveis.';
    }
    function addLink(data={}){
        const p='links['+(linkCounter++)+']';const {grid}=row(find('link-rows'),'Vínculo de acesso',updateRequirement);
        const r=field(grid,'Função *',p+'[role_id]',data.role_id,'text',roles);r.dataset.role='true';
        const c=context(grid,p,data.network_id,data.unit_id);
        function sync(){
            const role=roles.find(x=>String(x.id)===r.value);
            const global=role?.slug==='vitallis-admin';
            c.n.disabled=global;c.u.disabled=global;
            if(global){c.n.value='';c.sync('');}
            else if(role?.scope_type==='unit'||role?.scope_type==='network'){c.n.value=String(role.network_id);c.sync(role.scope_type==='unit'?role.unit_id:c.u.value);}
            updateRequirement();
        }
        r.addEventListener('change',()=>{sync();const slug=roles.find(x=>String(x.id)===r.value)?.slug;const council=slug==='doctor'?'CRM':slug==='nursing'?'COREN':null;if(council&&!Array.from(find('registration-rows').querySelectorAll('input[name$="[council]"]')).some(x=>x.value.trim().toUpperCase()===council))addReg({council});});sync();
    }
    function addSpec(parent,prefix,data={}){
        const {grid}=row(parent,'Especialidade');
        hidden(grid,prefix+'[id]',data.id);
        field(grid,'Especialidade *',prefix+'[specialty_id]',data.specialty_id,'text',specialties);
        field(grid,'RQE',prefix+'[rqe]',data.rqe);
        field(grid,'Principal',prefix+'[is_primary]',asBool(data.is_primary,false),'text',primaryOptions,null);
        field(grid,'Situação',prefix+'[active]',asBool(data.active),'text',activeOptions,null);
        field(grid,'Data do registro',prefix+'[registered_at]',data.registered_at,'date');
        field(grid,'Observações',prefix+'[notes]',data.notes,'textarea');
    }
    function addReg(data={}){
        const p='registrations['+(regCounter++)+']';const {outer,grid}=row(find('registration-rows'),'Registro profissional');
        hidden(grid,p+'[id]',data.id);
        field(grid,'Conselho *',p+'[council]',data.council);
        field(grid,'Número *',p+'[registration_number]',data.registration_number);
        field(grid,'UF do registro *',p+'[registration_state]',data.registration_state,'text',uf);
        field(grid,'Categoria',p+'[professional_category]',data.professional_category);
        field(grid,'Emissão',p+'[issued_at]',data.issued_at,'date');
        field(grid,'Validade',p+'[expires_at]',data.expires_at,'date');
        field(grid,'Situação',p+'[active]',asBool(data.active),'text',activeOptions,null);
        field(grid,'Observações',p+'[notes]',data.notes,'textarea');
        const wrap=el('div','mt-3 space-y-3');const btn=el('button','text-sm font-medium text-emerald-700','+ Adicionar especialidade / RQE');btn.type='button';
        let si=0;const add=(s={})=>addSpec(wrap,p+'[specialties]['+(si++)+']',s);
        outer.append(btn,wrap);btn.onclick=()=>add();Object.values(data.specialties||{}).forEach(add);
    }
    function addContract(data={}){
        const p='contracts['+(contractCounter++)+']';const {grid}=row(find('contract-rows'),'Contrato profissional');
        hidden(grid,p+'[id]',data.id);
        context(grid,p,data.network_id,data.unit_id);
        const type=field(grid,'Tipo de contratação *',p+'[contract_type]',data.contract_type,'text',contractTypes);
        field(grid,'Matrícula',p+'[employee_number]',data.employee_number);
        field(grid,'Cargo',p+'[job_title]',data.job_title);
        field(grid,'CBO (6 dígitos)',p+'[cbo]',data.cbo);
        const cnpj=field(grid,'CNPJ (sem pontuação)',p+'[cnpj]',data.cnpj);
        const legal=field(grid,'Razão social',p+'[legal_name]',data.legal_name);
        field(grid,'Início',p+'[starts_at]',data.starts_at,'date');field(grid,'Encerramento',p+'[ends_at]',data.ends_at,'date');
        field(grid,'Situação',p+'[active]',asBool(data.active),'text',activeOptions,null);field(grid,'Observações',p+'[notes]',data.notes,'textarea');
        function sync(){const show=type.value==='pj'||!!cnpj.value||!!legal.value;cnpj.parentElement.hidden=!show;legal.parentElement.hidden=!show;}
        type.addEventListener('change',sync);sync();
    }
    initialLinks.forEach(addLink);initialRegs.forEach(addReg);initialContracts.forEach(addContract);
    find('add-link').onclick=()=>addLink();
    find('add-registration').onclick=()=>{const slugs=selectedSlugs();const existing=Array.from(find('registration-rows').querySelectorAll('input[name$="[council]"]')).map(x=>x.value.toUpperCase());addReg({council:slugs.includes('doctor')&&!existing.includes('CRM')?'CRM':slugs.includes('nursing')&&!existing.includes('COREN')?'COREN':''});};
    find('add-contract').onclick=()=>addContract();
    function tab(key){
        document.querySelectorAll('[data-panel]').forEach(p=>p.hidden=p.dataset.panel!==key);
        document.querySelectorAll('[data-tab]').forEach(b=>{const active=b.dataset.tab===key;b.setAttribute('aria-selected',String(active));b.classList.toggle('bg-emerald-50',active);b.classList.toggle('text-emerald-700',active);});
    }
    document.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>tab(b.dataset.tab));
    const first=errors[0]||'';
    tab(first.startsWith('links')?'links':first.startsWith('registrations')?'professional':first.startsWith('contracts')?'contracts':/^(password|reason)/.test(first)?'security':'personal');
    function toggleManual(modeId,panelId){const mode=find(modeId),panel=find(panelId);if(!mode||!panel)return;const sync=()=>{panel.hidden=mode.value!=='manual';panel.querySelectorAll('input').forEach(n=>n.disabled=panel.hidden);};mode.addEventListener('change',sync);sync();}
    toggleManual('password_mode','manual-password');toggleManual('reset-mode','reset-manual');
    if(find('open-reset')){find('open-reset').onclick=()=>find('reset-dialog').showModal();find('cancel-reset').onclick=()=>find('reset-dialog').close();if(errors.some(key=>/^(password|reason)/.test(key)))find('reset-dialog').showModal();}
    updateRequirement();
    const form=find('vitallis-user-form'), dialog=find('reset-dialog');
    const tabs=[...form.querySelectorAll('[data-tab]')];
    const reset=dialog?.querySelector('form');
    const fieldKey=n=>n.name?.replaceAll('[','.').replaceAll(']','');
    const marks=new Map();
    let sequence=0;
    function paint(){
        for(const b of tabs){
            const count=[...marks.keys()].filter(n=>n.isConnected && (n.closest('[data-panel]')?.dataset.panel || 'security')===b.dataset.tab).length;
            if(count)b.dataset.pending=String(count);else delete b.dataset.pending;
            b.setAttribute('aria-label',b.textContent+(count?', pendências: '+count:''));
        }
    }
    function clearMark(n){
        marks.get(n)?.remove();marks.delete(n);
        n.removeAttribute('aria-invalid');n.removeAttribute('aria-describedby');
    }
    function mark(n,msg){
        if(!n||marks.has(n))return;
        const hint=el('small','vit-hint',msg);hint.id='vit-hint-'+(++sequence);
        n.setAttribute('aria-invalid','true');n.setAttribute('aria-describedby',hint.id);
        n.after(hint);marks.set(n,hint);
    }
    function reveal(root){
        paint();
        const bad=[...root.querySelectorAll('[aria-invalid=true]')];
        if(!bad.length)return;
        const first=bad[0], key=first.closest('[data-panel]')?.dataset.panel||'security';
        tab(key);
        if(root===reset&&!dialog.open)dialog.showModal();
        const box=root===reset?dialog:document.body;
        box.querySelector(':scope > .vit-notice')?.remove();
        const notice=el('div','vit-notice');notice.setAttribute('role','alert');
        const close=el('button','','×');close.type='button';close.setAttribute('aria-label','Fechar aviso');
        close.onclick=()=>notice.remove();
        notice.append(el('span','',bad.length===1?marks.get(first).textContent:'Confira os campos em vermelho. '+marks.get(first).textContent),close);
        box.append(notice);setTimeout(()=>notice.remove(),5000);
        first.focus({preventScroll:true});first.scrollIntoView({block:'center'});
    }
    const rows=id=>[...find(id).children];
    const get=(r,k)=>r.querySelector('[name$="['+k+']"]');
    const val=(r,k)=>get(r,k)?.value.trim()||'';
    function blank(r){
        return ![...r.querySelectorAll('[name]')].some(n=>!n.disabled && n.value.trim() && !n.name.endsWith('[active]') && !(n.name.endsWith('[is_primary]')&&n.value==='0'));
    }
    const required=(r,k,msg)=>{if(!val(r,k))mark(get(r,k),msg)};
    function validate(root){
        for(const n of marks.keys())if(!n.isConnected||root.contains(n))clearMark(n);
        const item=name=>root.elements.namedItem(name);
        if(root===form){
            if(!item('name').value.trim())mark(item('name'),'Informe o nome completo.');
            if(!item('email').value.trim()||item('email').validity.typeMismatch)mark(item('email'),'Informe um e-mail válido, como nome@exemplo.com.');
            for(const [k,len,label] of [['cpf',11,'CPF'],['postal_code',8,'CEP']]){
                const n=find('profile-'+k);
                if(n.value.trim()&&n.value.replace(/\D/g,'').length!==len)mark(n,'Informe os '+len+' números do '+label+'.');
            }
            const links=rows('link-rows'), used=links.filter(r=>!blank(r));
            if(!used.length)mark(get(links[0]||form,'role_id')||find('add-link'),'Selecione pelo menos uma função em Vínculos de acesso.');
            const seen=new Set();
            for(const r of used){
                const role=roles.find(x=>String(x.id)===val(r,'role_id'));
                required(r,'role_id','Escolha a função deste vínculo.');
                if(role&&role.slug!=='vitallis-admin')required(r,'network_id','Escolha a rede onde a pessoa vai trabalhar.');
                if(role?.slug==='unit-manager')required(r,'unit_id','Selecione a unidade que a pessoa vai gerenciar.');
                const id=['role_id','network_id','unit_id'].map(k=>val(r,k)).join('/');
                if(seen.has(id))mark(get(r,'role_id'),'Este vínculo já foi incluído. Altere a função ou o local, ou remova a repetição.');
                seen.add(id);
            }
            const regs=rows('registration-rows').filter(r=>!blank(r));
            for(const [slug,code] of [['doctor','CRM'],['nursing','COREN']]){
                if(!selectedSlugs().includes(slug))continue;
                const matches=regs.filter(r=>val(r,'council').toUpperCase()===code);
                if(!matches.some(r=>val(r,'active')==='1'))
                    mark(matches.length?get(matches[0],'active'):find('add-registration'),'Inclua um registro ativo do '+code+' para a função escolhida.');
            }
            for(const r of regs){
                required(r,'council','Informe o conselho profissional, como CRM ou COREN.');
                const code=val(r,'council').toUpperCase();
                required(r,'registration_number','Informe o número do '+(['CRM','COREN'].includes(code)?code:'registro profissional')+'.');
                required(r,'registration_state','Selecione o estado onde o registro foi emitido.');
                if(val(r,'expires_at')&&val(r,'expires_at')<val(r,'issued_at'))mark(get(r,'expires_at'),'A validade deve ser igual ou posterior à emissão.');
                const specs=[...r.querySelectorAll('[name$="[specialty_id]"]')];
                let primary=false;
                for(const n of specs){
                    const grid=n.parentElement.parentElement;
                    if(!blank(grid)&&!n.value)mark(n,'Escolha a especialidade ou remova esta linha.');
                    if(val(grid,'is_primary')==='1'&&val(grid,'active')==='1'){
                        if(primary)mark(get(grid,'is_primary'),'Marque apenas uma especialidade como principal.');
                        primary=true;
                    }
                }
            }
            for(const r of rows('contract-rows').filter(r=>!blank(r))){
                required(r,'network_id','Selecione a rede deste contrato.');
                required(r,'contract_type','Escolha o tipo de contratação.');
                if(val(r,'contract_type')==='pj'){
                    required(r,'cnpj','Informe o CNPJ da empresa.');
                    required(r,'legal_name','Informe a razão social da empresa.');
                }
                if(val(r,'cnpj')&&!/^[A-Z0-9]{12}[0-9]{2}$/.test(val(r,'cnpj')))mark(get(r,'cnpj'),'Digite os 14 caracteres do CNPJ sem pontuação, usando letras maiúsculas quando houver.');
                if(val(r,'cbo')&&!/^\d{6}$/.test(val(r,'cbo')))mark(get(r,'cbo'),'Digite os seis números do CBO.');
                if(val(r,'ends_at')&&val(r,'ends_at')<val(r,'starts_at'))mark(get(r,'ends_at'),'O encerramento deve ser igual ou posterior ao início.');
            }
        }else if(item('reason').value.trim().length<5)mark(item('reason'),'Explique o motivo da redefinição em pelo menos cinco caracteres.');
        if(item('password_mode')?.value==='manual'){
            const pass=item('password'),confirm=item('password_confirmation');
            if(pass.value.length<12)mark(pass,'Digite uma senha temporária com pelo menos 12 caracteres ou escolha a geração automática.');
            else if(new TextEncoder().encode(pass.value).length>72)mark(pass,'Escolha uma senha mais curta.');
            if(confirm.value!==pass.value)mark(confirm,'Repita a mesma senha nos dois campos.');
        }
        for(const [n,msg] of remote)if(root.contains(n))mark(n,msg);
        paint();
    }
    const remote=new Map();
    for(const root of [form,reset].filter(Boolean)){
        root.noValidate=true;
        let tried=false;
        const refresh=e=>{
            if(!tried)return;
            for(const n of remote.keys())if(!n.isConnected||n===e.target||n.tagName==='BUTTON'||(n.closest('[data-panel]')===e.target.closest('[data-panel]')&&e.target.tagName==='SELECT'))remote.delete(n);
            validate(root);
        };
        root.addEventListener('input',refresh);root.addEventListener('change',refresh);
        root.addEventListener('click',e=>{if(e.target.matches('button[type=button]:not([data-tab])'))refresh(e)});
        root.addEventListener('submit',e=>{
            tried=true;remote.clear();validate(root);
            if(root.querySelector('[aria-invalid=true]')){e.preventDefault();reveal(root);}
        });
        if(!errors.length||((root===reset)!==Boolean(reset&&errors.some(k=>/^(password|reason)/.test(k)))))continue;
        tried=true;
        for(const key of errors){
            const n=[...root.elements].find(n=>fieldKey(n)===key&&n.type!=='hidden')||
                (key.endsWith('.specialties')?[...root.elements].find(n=>fieldKey(n)?.startsWith(key+'.')&&n.name.endsWith('[is_primary]')):null)||
                find(({links:'add-link',registrations:'add-registration',contracts:'add-contract'})[key.split('.')[0]])||root.querySelector('input:not([type=hidden]),select');
            const raw=messages[key][0];
            const fallback=key==='email'?'Confira o e-mail. Ele deve ser válido e exclusivo deste usuário.':key==='profile.cpf'?'Confira o CPF. Ele deve ter 11 números e não pode estar em outra conta.':'Confira este campo e tente salvar novamente.';
            if(n)remote.set(n,/^(The |validation\.|These |Please |This |[A-Za-z_]+\.)/.test(raw)?fallback:raw);
        }
        validate(root);reveal(root);
    }

});
</script>
