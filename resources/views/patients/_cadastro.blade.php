@php
    $editing = $patient !== null;
@endphp
<div id="vpc">
    <div class="heading">
        <div>
            <a href="{{ route('patients.index') }}">← Voltar para pacientes</a>
            <h1>{{ $editing ? $patient->name : 'Cadastrar paciente' }}</h1>
        </div>
        @if ($editing)
            <span class="state">{{ $patient->active ? 'Paciente ativo' : 'Paciente inativo' }}</span>
        @endif
    </div>
    @if ($errors->any())
        <div class="alert server-summary" role="alert">
            <strong>Verifique os dados informados.</strong>
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    @if (!$editing && $networks->isEmpty())
        <div class="alert" role="alert">Nenhuma rede disponível para cadastrar o paciente.</div>
    @endif
    <form action="{{ $editing ? route('patients.update', $patient) : route('patients.store') }}" method="POST">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="tabs" role="tablist" aria-label="Cadastro de paciente">
            <button type="button" role="tab" id="vpc-dados" aria-controls="painel-dados" aria-selected="true">Dados pessoais</button>
            <button type="button" role="tab" id="vpc-contato" aria-controls="painel-contato" aria-selected="false">Contato e endereço</button>
        @if (!$editing)
            <button type="button" role="tab" id="vpc-rede" aria-controls="painel-rede" aria-selected="false">Vínculo assistencial</button>
        @endif
        </div>
        <section id="painel-dados" role="tabpanel" aria-labelledby="vpc-dados">
        <div class="fields">
            <div class="wide">
                <label for="name">Nome completo *</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    required
                    maxlength="255"
                    value="{{ old('name', $patient?->name) }}" placeholder="Ex.: Ana Paula Santos" @error('name') aria-invalid="true" aria-describedby="vpc-error-name" @enderror>
                @error('name')<p class="error" id="vpc-error-name">{{ $message }}</p>@enderror
            </div>
            <div class="wide">
                <label for="social_name">Nome social</label>
                <input
                    id="social_name"
                    name="social_name"
                    type="text"
                    maxlength="255"
                    value="{{ old('social_name', $patient?->social_name) }}" placeholder="Ex.: Ana" @error('social_name') aria-invalid="true" aria-describedby="vpc-error-social_name" @enderror>
                @error('social_name')<p class="error" id="vpc-error-social_name">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cpf">CPF</label>
                <input
                    id="cpf"
                    name="cpf"
                    type="text"
                    maxlength="14"
                    value="{{ old('cpf', $patient?->cpf) }}" placeholder="000.000.000-00" inputmode="numeric" @error('cpf') aria-invalid="true" aria-describedby="vpc-error-cpf" @enderror>
                @error('cpf')<p class="error" id="vpc-error-cpf">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cns">CNS</label>
                <input
                    id="cns"
                    name="cns"
                    type="text"
                    maxlength="20"
                    value="{{ old('cns', $patient?->cns) }}" placeholder="15 dígitos" inputmode="numeric" @error('cns') aria-invalid="true" aria-describedby="vpc-error-cns" @enderror>
                @error('cns')<p class="error" id="vpc-error-cns">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="birth_date">Data de nascimento</label>
                <input
                    id="birth_date"
                    name="birth_date"
                    type="date"
                    max="{{ now()->format('Y-m-d') }}"
                    value="{{ old('birth_date', $patient?->birth_date ? \Carbon\Carbon::parse($patient?->birth_date)->format('Y-m-d') : '') }}" @error('birth_date') aria-invalid="true" aria-describedby="vpc-error-birth_date" @enderror>
                @error('birth_date')<p class="error" id="vpc-error-birth_date">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="sex">Sexo</label>
                <select
                    id="sex"
                    name="sex" @error('sex') aria-invalid="true" aria-describedby="vpc-error-sex" @enderror>
                    <option value="">
                        Não informado
                    </option>
                    <option
                        value="masculino"
                        @selected(old('sex', $patient?->sex) === 'masculino')
                    >
                        Masculino
                    </option>
                    <option
                        value="feminino"
                        @selected(old('sex', $patient?->sex) === 'feminino')
                    >
                        Feminino
                    </option>
                    <option
                        value="intersexo"
                        @selected(old('sex', $patient?->sex) === 'intersexo')
                    >
                        Intersexo
                    </option>
                    <option
                        value="nao_informado"
                        @selected(old('sex', $patient?->sex) === 'nao_informado')
                    >
                        Prefere não informar
                    </option>
                </select>
                @error('sex')<p class="error" id="vpc-error-sex">{{ $message }}</p>@enderror
            </div>
            <div class="wide">
                <label for="mother_name">Nome da mãe</label>
                <input
                    id="mother_name"
                    name="mother_name"
                    type="text"
                    maxlength="255"
                    value="{{ old('mother_name', $patient?->mother_name) }}" placeholder="Ex.: Helena Santos" @error('mother_name') aria-invalid="true" aria-describedby="vpc-error-mother_name" @enderror>
                @error('mother_name')<p class="error" id="vpc-error-mother_name">{{ $message }}</p>@enderror
            </div>
            <div class="wide">
                <label for="father_name">Nome do pai</label>
                <input
                    id="father_name"
                    name="father_name"
                    type="text"
                    maxlength="255"
                    value="{{ old('father_name', $patient?->father_name) }}" placeholder="Ex.: Paulo Santos" @error('father_name') aria-invalid="true" aria-describedby="vpc-error-father_name" @enderror>
                @error('father_name')<p class="error" id="vpc-error-father_name">{{ $message }}</p>@enderror
            </div>
        </div>
        </section>
        <section id="painel-contato" role="tabpanel" aria-labelledby="vpc-contato">
        <div class="fields">
            <div class="wide">
                <label for="email">E-mail</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="255"
                    value="{{ old('email', $patient?->email) }}" placeholder="Ex.: ana@example.com" @error('email') aria-invalid="true" aria-describedby="vpc-error-email" @enderror>
                @error('email')<p class="error" id="vpc-error-email">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone">Telefone</label>
                <input
                    id="phone"
                    name="phone"
                    type="text"
                    maxlength="30"
                    value="{{ old('phone', $patient?->phone) }}" placeholder="(71) 3000-0000" inputmode="tel" @error('phone') aria-invalid="true" aria-describedby="vpc-error-phone" @enderror>
                @error('phone')<p class="error" id="vpc-error-phone">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="mobile_phone">Celular</label>
                <input
                    id="mobile_phone"
                    name="mobile_phone"
                    type="text"
                    maxlength="30"
                    value="{{ old('mobile_phone', $patient?->mobile_phone) }}" placeholder="(71) 90000-0000" inputmode="tel" @error('mobile_phone') aria-invalid="true" aria-describedby="vpc-error-mobile_phone" @enderror>
                @error('mobile_phone')<p class="error" id="vpc-error-mobile_phone">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="postal_code">CEP</label>
                <input
                    id="postal_code"
                    name="postal_code"
                    type="text"
                    maxlength="10"
                    value="{{ old('postal_code', $patient?->postal_code) }}" placeholder="40000-000" inputmode="numeric" @error('postal_code') aria-invalid="true" aria-describedby="vpc-error-postal_code" @enderror>
                @error('postal_code')<p class="error" id="vpc-error-postal_code">{{ $message }}</p>@enderror
            </div>
            <div class="wide">
                <label for="street">Logradouro</label>
                <input
                    id="street"
                    name="street"
                    type="text"
                    maxlength="255"
                    value="{{ old('street', $patient?->street) }}" placeholder="Ex.: Avenida Sete de Setembro" @error('street') aria-invalid="true" aria-describedby="vpc-error-street" @enderror>
                @error('street')<p class="error" id="vpc-error-street">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="number">Número</label>
                <input
                    id="number"
                    name="number"
                    type="text"
                    maxlength="20"
                    value="{{ old('number', $patient?->number) }}" placeholder="Ex.: 125" @error('number') aria-invalid="true" aria-describedby="vpc-error-number" @enderror>
                @error('number')<p class="error" id="vpc-error-number">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="complement">Complemento</label>
                <input
                    id="complement"
                    name="complement"
                    type="text"
                    maxlength="255"
                    value="{{ old('complement', $patient?->complement) }}" placeholder="Ex.: Bloco B, apto. 302" @error('complement') aria-invalid="true" aria-describedby="vpc-error-complement" @enderror>
                @error('complement')<p class="error" id="vpc-error-complement">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="district">Bairro</label>
                <input
                    id="district"
                    name="district"
                    type="text"
                    maxlength="255"
                    value="{{ old('district', $patient?->district) }}" placeholder="Ex.: Centro" @error('district') aria-invalid="true" aria-describedby="vpc-error-district" @enderror>
                @error('district')<p class="error" id="vpc-error-district">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="city">Cidade</label>
                <input
                    id="city"
                    name="city"
                    type="text"
                    maxlength="255"
                    value="{{ old('city', $patient?->city) }}" placeholder="Ex.: Salvador" @error('city') aria-invalid="true" aria-describedby="vpc-error-city" @enderror>
                @error('city')<p class="error" id="vpc-error-city">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="state">UF</label>
                <input
                    id="state"
                    name="state"
                    type="text"
                    maxlength="2"
                    value="{{ old('state', $patient?->state) }}" placeholder="BA" @error('state') aria-invalid="true" aria-describedby="vpc-error-state" @enderror>
                @error('state')<p class="error" id="vpc-error-state">{{ $message }}</p>@enderror
            </div>
        </div>
        </section>
        @if (!$editing)
        <section id="painel-rede" role="tabpanel" aria-labelledby="vpc-rede">
            <p class="hint">Escolha a rede responsável pelo cadastro. A unidade de origem indica onde o primeiro vínculo foi feito.</p>
        <div class="fields">
            <div class="wide">
                <label for="network_id">Rede *</label>
                <select
                    id="network_id"
                    name="network_id"
                    required @error('network_id') aria-invalid="true" aria-describedby="vpc-error-network_id" @enderror>
                    <option value="">
                        Selecione uma rede
                    </option>
                    @foreach($networks as $network)
                        <option
                            value="{{ $network->id }}"
                            @selected(
                                (string) old('network_id')
                                === (string) $network->id
                            )
                        >
                            {{ $network->name }}
                        </option>
                    @endforeach
                </select>
                @error('network_id')<p class="error" id="vpc-error-network_id">{{ $message }}</p>@enderror
            </div>
            <div class="wide">
                <label for="origin_unit_id">Unidade de origem</label>
                <select
                    id="origin_unit_id"
                    name="origin_unit_id" @error('origin_unit_id') aria-invalid="true" aria-describedby="vpc-error-origin_unit_id" @enderror>
                    <option value="">
                        Selecione uma unidade
                    </option>
                    @foreach($units as $unit)
                        <option
                            value="{{ $unit->id }}"
                            data-network-id="{{ $unit->network_id }}"
                            @selected(
                                (string) old('origin_unit_id')
                                === (string) $unit->id
                            )
                        >
                            {{ $unit->name }}
                        </option>
                    @endforeach
                </select>
                @error('origin_unit_id')<p class="error" id="vpc-error-origin_unit_id">{{ $message }}</p>@enderror
            </div>
        </div>
        </section>
        @endif
        <div class="actions">
            <span class="note">* Campo obrigatório</span>
            <a href="{{ route('patients.index') }}">Cancelar</a>
            <button type="submit" class="save" @disabled(!$editing && $networks->isEmpty())>{{ $editing ? 'Salvar alterações' : 'Cadastrar paciente' }}</button>
        </div>
    </form>
</div>
<style>
#vpc{color:#0f172a;width:100%;font-size:14px;line-height:1.45}
#vpc [hidden]{display:none!important}
#vpc .heading,#vpc .actions,#vpc .tabs{display:flex;align-items:center;flex-wrap:wrap;gap:12px}
#vpc .heading{justify-content:space-between;margin-bottom:16px}
#vpc .heading a{color:#047857;font-weight:500}
#vpc .heading a:hover{text-decoration:underline}
#vpc h1{font-size:24px;line-height:1.3;font-weight:600;margin:8px 0 0;overflow-wrap:anywhere}
#vpc .state{font-weight:500;color:#475569;background:#f1f5f9;border-radius:30px;padding:5px 12px;font-size:12px}
#vpc form{background:white;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 1px 3px #0f172a0d}
#vpc .tabs{position:sticky;top:0;z-index:5;background:white;border-radius:12px 12px 0 0;border-bottom:1px solid #e2e8f0;gap:4px;padding:8px 16px}
#vpc button,#vpc .actions a{font-size:14px;cursor:pointer;border-radius:8px;font-weight:600;padding:9px 15px;line-height:20px}
#vpc .tabs button{color:#475569;padding:8px 12px}
#vpc .tabs button:hover{background:#f1f5f9}
#vpc .tabs button[aria-selected=true]{background:#ecfdf5;color:#047857}
#vpc :is(a,button):focus-visible{outline:2px solid #059669;outline-offset:2px}
#vpc section{padding:20px;scroll-margin:80px}
#vpc .fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
#vpc .wide{grid-column:span 2}
#vpc label{display:block;color:#334155;margin-bottom:6px;font-weight:500}
#vpc :is(select,input:not([type=hidden])){background:white;border:1px solid #cbd5e1;border-radius:8px;display:block;width:100%;min-width:0;font-size:14px;height:42px;padding:9px 12px;color:#0f172a}
#vpc input::placeholder{color:#8492a6}
#vpc :is(input,select):focus{border-color:#059669;box-shadow:0 0 0 3px #d1fae5;outline:0}
#vpc #state{text-transform:uppercase}
#vpc .hint{color:#64748b;font-size:13px;margin:0 0 16px}
#vpc .error{font-size:13px;color:#b91c1c;margin-top:5px}
#vpc .alert{background:#fef2f2;color:#991b1b;padding:12px 16px;margin-bottom:14px;border:1px solid #fecaca;border-radius:10px}
#vpc .actions{position:sticky;bottom:0;z-index:4;padding:12px 18px;justify-content:flex-end;background:#f8fafc;border-top:1px solid #e2e8f0;border-radius:0 0 12px 12px}
#vpc .actions a{background:white;color:#334155;border:1px solid #cbd5e1;font-weight:500}
#vpc .actions a:hover{background:#f1f5f9}
#vpc .save{background:#047857;color:white;border:1px solid #047857}
#vpc .save:hover{background:#065f46}
#vpc .save:disabled{cursor:not-allowed;opacity:.55}
#vpc .note{margin-right:auto;color:#64748b;font-size:12px}
@media(max-width:1150px){#vpc .fields{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-height:780px){#vpc section{padding:14px 18px}#vpc .fields{gap:10px 16px}#vpc .heading{margin-bottom:10px}}
@media(max-width:680px){
#vpc .fields{grid-template-columns:minmax(0,1fr)}
#vpc .wide{grid-column:auto}
#vpc section{padding:14px}
#vpc .tabs{position:static;padding:8px}
#vpc .tabs button{font-size:13px;padding:7px 9px}
#vpc .actions{gap:6px;padding:10px}
#vpc .note{display:none}
#vpc .actions :is(a,button){padding:8px;font-size:13px}
}
#vpc .tabs button[data-pending]{color:#991b1b;background:#fff1f2}
#vpc .tabs button[data-pending]::after{content:attr(data-pending);display:inline-block;background:#b91c1c;color:white;border-radius:16px;padding:1px 6px;font-size:12px;margin-left:6px}
#vpc .tabs button[data-pending][aria-selected=true]{box-shadow:inset 0 -3px #b91c1c}
#vpc [aria-invalid=true]{border-color:#dc2626!important;outline:1px solid #dc2626!important;scroll-margin:100px}
#vpc .notice{position:fixed;z-index:9999;right:1rem;top:1rem;width:min(26rem,calc(100vw - 2rem));border:1px solid #fca5a5;border-radius:12px;display:flex;gap:12px;align-items:center;padding:14px 16px;background:#fff1f2;color:#991b1b;box-shadow:0 6px 22px #0002;font-size:14px}
#vpc .notice button{margin-left:auto;font-size:22px;padding:0 6px}
#vpc button:disabled{cursor:wait}
</style>
<script>
(() => {
    const root=document.getElementById('vpc');
    const form=root.querySelector('form');
    const tabs=Array.from(root.querySelectorAll('[role=tab]'));
    const panels=tabs.map(tab=>document.getElementById(tab.getAttribute('aria-controls')));
    let active=0;
    function selectTab(index,focus=false){
        active=index;
        tabs.forEach((tab,i)=>{
            tab.setAttribute('aria-selected',String(index===i));
            tab.tabIndex=index===i?0:-1;
            panels[i].hidden=index!==i;
        });
        if(focus)tabs[index].focus();
    }
    tabs.forEach((tab,i)=>{
        tab.onclick=()=>selectTab(i);
        tab.onkeydown=e=>{
            const to={ArrowLeft:(i+tabs.length-1)%tabs.length,ArrowRight:(i+1)%tabs.length,Home:0,End:tabs.length-1};
            if(Object.hasOwn(to,e.key)){e.preventDefault();selectTab(to[e.key],true);}
        };
    });
    const net=form.elements.namedItem('network_id'), unit=form.elements.namedItem('origin_unit_id');
    if(net&&unit){
        const filter=()=>{
            for(const option of unit.options){
                const unavailable=!!option.value && (!net.value||option.dataset.networkId!==net.value);
                option.hidden=option.disabled=unavailable;
            }
            if(unit.selectedOptions[0]?.disabled)unit.value='';
        };
        net.addEventListener('change',filter);
        filter();
    }
    const fields=Array.from(form.querySelectorAll('input:not([type=hidden]),select'));
    const server=new Map();
    const feedback=new Map();
    let attempted=false, saving=false;
    for(const field of fields){
        let note=document.getElementById('vpc-error-'+field.id);
        if(note){
            const raw=note.textContent.trim();
            const fallback={cpf:'Confira o CPF e verifique se já está cadastrado.',cns:'Confira o CNS e verifique se já está cadastrado.',network_id:'Selecione uma rede disponível.',origin_unit_id:'Confira se a unidade pertence à rede selecionada.'};
            server.set(field,/^(The |validation\.|Please |This )/.test(raw)?(fallback[field.name]||'Confira este campo e tente novamente.'):raw);
        }else{
            note=document.createElement('p');
            note.id='vpc-error-'+field.id;
            note.className='error';note.hidden=true;
            field.after(note);
        }
        feedback.set(field,note);
    }
    function problem(field){
        const v=field.value.trim(), key=field.name;
        if(server.has(field))return server.get(field);
        if(field.validity.badInput)return 'Confira o valor informado.';
        if(!v)return field.required?(key==='name'?'Informe o nome completo.':'Selecione a rede do paciente.'):'';
        if(field.validity.rangeOverflow && key==='birth_date')return 'O nascimento não pode ser depois de hoje.';
        if(field.validity.typeMismatch && key==='email')return 'Informe um e-mail válido, como ana@example.com.';
        if(key==='state'&&!/^[a-zA-Z]{2}$/.test(v))return 'Informe a UF com duas letras, como BA.';
        const expected={cpf:[11,'CPF'],cns:[15,'CNS'],postal_code:[8,'CEP']}[key];
        if(expected&&(!/^[0-9. -]+$/.test(v)||v.replace(/\D/g,'').length!==expected[0]))
            return 'Informe os '+expected[0]+' números do '+expected[1]+'.';
        if(!field.validity.valid)return 'Confira o valor informado.';
        return '';
    }
    function paint(){
        const errors=[];
        for(const field of fields){
            const note=feedback.get(field), reason=problem(field);
            if(reason){
                errors.push(field);
                note.hidden=false;note.textContent=reason;
                field.setAttribute('aria-invalid','true');
                field.setAttribute('aria-describedby',note.id);
            }else{
                note.hidden=true;note.textContent='';
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            }
        }
        tabs.forEach((tab,i)=>{
            const count=errors.filter(f=>panels[i].contains(f)).length;
            if(count)tab.dataset.pending=count;
            else delete tab.dataset.pending;
            tab.setAttribute('aria-label',tab.textContent+(count?', pendências: '+count:''));
        });
        return errors;
    }
    function reveal(errors){
        if(!errors.length)return;
        const first=errors[0];
        selectTab(panels.findIndex(p=>p.contains(first)));
        root.querySelector('.notice')?.remove();
        const notice=document.createElement('div'), text=document.createElement('span'), close=document.createElement('button');
        notice.className='notice';notice.setAttribute('role','alert');
        text.textContent=(errors.length>1?'Confira os campos em vermelho. ':'')+feedback.get(first).textContent;
        close.type='button';close.textContent='×';close.setAttribute('aria-label','Fechar aviso');
        close.onclick=()=>notice.remove();
        notice.append(text,close);root.append(notice);
        setTimeout(()=>notice.remove(),5000);
        first.focus({preventScroll:true});first.scrollIntoView({block:'center'});
    }
    function refresh(e){
        if(!attempted)return;
        server.delete(e.target);
        if(e.target===net)server.delete(unit);
        paint();
        root.querySelector('.notice')?.remove();
    }
    selectTab(0);
    form.noValidate=true;
    if(server.size){
        attempted=true;
        const summary=root.querySelector('.server-summary');
        if(summary&&summary.querySelectorAll('p').length===server.size)summary.hidden=true;
        reveal(paint());
    }
    form.addEventListener('input',refresh);
    form.addEventListener('change',refresh);
    const save=form.querySelector('.save'), original=save.textContent;
    const initiallyDisabled=save.disabled;
    form.addEventListener('submit',e=>{
        if(saving||initiallyDisabled){e.preventDefault();return;}
        attempted=true;
        const errors=paint();
        if(errors.length){e.preventDefault();reveal(errors);return;}
        saving=true;save.disabled=true;save.textContent='Salvando…';
    });
    window.addEventListener('pageshow',()=>{
        saving=false;save.disabled=initiallyDisabled;save.textContent=original;
    });
})();
</script>

{{-- vitallis-pacientes-cep-v1 --}}
<style>
.vt-cep-help{font-size:12px;color:#475569;line-height:1.45;overflow-wrap:anywhere}
.vt-cep-help:has(span:not(:empty)){margin-top:5px}
.vt-cep-help button{display:inline-block;background:transparent;color:#047857;text-decoration:underline;font-size:12px;font-weight:600;padding:2px 0;margin-left:5px;cursor:pointer;border:0}
.vt-cep-help button[hidden]{display:none!important}
</style>
<script>
(() => {
  'use strict';
  function setup(input) {
    const form = input.form;
    if (!form || input.dataset.vtCepBound || input.disabled || input.readOnly) return;
    const field = name => form.querySelector('[name="'+name+'"],[name$="['+name+']"],#'+name);
    const fields = {logradouro:field('street'),bairro:field('district'),localidade:field('city'),uf:field('state')};
    if (Object.values(fields).some(x=>!x)) return;
    input.dataset.vtCepBound='1';
    const info=document.createElement('div'),status=document.createElement('span'),action=document.createElement('button');
    info.className='vt-cep-help';
    status.setAttribute('role','status');
    status.setAttribute('aria-live','polite');
    action.type='button';
    action.hidden=true;
    info.append(status,action);
    input.insertAdjacentElement('afterend',info);
    const digits=s=>s.replace(/\D/g,'').slice(0,8);
    const mask=s=>s.length>5?s.slice(0,5)+'-'+s.slice(5):s;
    const formatOK=input.type==='text'||input.type==='tel'||input.type==='search';
    input.inputMode='numeric';
    if (formatOK) {
      if(input.maxLength===8)input.maxLength=9;
      if(/^\d{8}$/.test(input.value)&&!input.pattern)input.value=mask(input.value);
    }
    let seq=0, timer, controller, last=digits(input.value), edits=0;
    const auto=new Map();
    function tell(message,label,fn) {
      status.textContent=message;
      action.hidden=!label;
      action.textContent=label||'';
      action.onclick=fn||null;
    }
    let writing=false;
    for (const el of Object.values(fields)){
      const mark=()=>{if(!writing){auto.delete(el);edits++}};
      el.addEventListener('input',mark);
      el.addEventListener('change',mark);
    }
    function put(el,value){
      writing=true;
      try{
        el.value=value;
        el.dispatchEvent(new Event('input',{bubbles:true}));
        el.dispatchEvent(new Event('change',{bubbles:true}));
      }finally{writing=false}
    }
    function clearAuto(){
      for (const [el,value] of auto)if(el.value===value)put(el,'');
      auto.clear();
    }
    function cancel(){
      seq++;
      clearTimeout(timer);
      controller?.abort();
      tell('');
    }
    async function lookup(cep){
      cancel();
      const key=seq, before=edits, ctrl=new AbortController();
      controller=ctrl;
      const current=()=>key===seq&&digits(input.value)===cep;
      const timeout=setTimeout(()=>ctrl.abort(),6500);
      tell('Consultando CEP…');
      try{
        const res=await fetch('https://viacep.com.br/ws/'+cep+'/json/',{
          signal:ctrl.signal,credentials:'omit',referrerPolicy:'no-referrer',redirect:'error',cache:'no-store'
        });
        if(!res.ok)throw Error();
        const data=await res.json();
        if(!current())return;
        if(data.erro===true||data.erro==='true'){
          tell('CEP não encontrado. Confira o número ou preencha o endereço manualmente.');return;
        }
        if(digits(String(data.cep||''))!==cep)throw Error();
        const changes=[];
        let missing=false;
        for(const [name,el] of Object.entries(fields)){
          let value=typeof data[name]==='string'?data[name].trim():'';
          if(name==='uf')value=value.toUpperCase();
          if(!value||el.disabled||el.readOnly||(el.maxLength>0&&value.length>el.maxLength)
            ||(el.tagName==='SELECT'&&![...el.options].some(o=>o.value===value))){
            missing=true;continue;
          }
          if(el.value.trim()!==value)changes.push([el,value]);
        }
        if(!changes.length){tell(missing?'CEP localizado. Confira os campos não informados.':'Endereço conferido pelo CEP.');return;}
        const apply=()=>{
          if(!current())return;
          for(const [el,value] of changes){
            if(el.disabled||el.readOnly)continue;
            put(el,value);
            auto.set(el,el.value);
          }
          tell(missing?'Endereço parcial. Confira e complete os campos restantes.':'Endereço preenchido. Confira o número e o complemento.');
        };
        if(before!==edits||changes.some(([el])=>el.value.trim()!=='')){
          const summary=changes.map(([,v])=>v).join(' · ');
          tell('Endereço encontrado. Confira antes de substituir os campos: '+summary,'Usar endereço do CEP',apply);
        }else apply();
      }catch(err){
        if(current())tell('Consulta indisponível. Preencha manualmente ou tente novamente.','Tentar novamente',()=>{if(current())lookup(cep)});
      }finally{clearTimeout(timeout)}
    }
    function onCep(){
      const cep=digits(input.value);
      if(formatOK&&!input.pattern){
        const pos=input.selectionStart??input.value.length;
        const n=digits(input.value.slice(0,pos)).length;
        if(input.value!==mask(cep)){
          input.value=mask(cep);
          const cursor=n+(n>5?1:0);
          input.setSelectionRange(cursor,cursor);
        }
      }
      if(cep===last)return;
      last=cep;cancel();clearAuto();
      if(cep.length===8)timer=setTimeout(()=>lookup(cep),250);
      else if(cep.length)tell('Informe os 8 dígitos do CEP.');
    }
    input.addEventListener('input',onCep);
    input.addEventListener('change',onCep);
    form.addEventListener('reset',()=>{cancel();auto.clear();setTimeout(()=>last=digits(input.value),0)});
    form.addEventListener('submit',cancel);
  }
  const start=()=>document.querySelectorAll('input[name="postal_code"],input[name$="[postal_code]"],input#postal_code').forEach(setup);
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();

</script>
