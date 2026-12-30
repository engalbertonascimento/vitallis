{{-- Layout administrativo de cadastro e edição — padrão compacto do Vitallis. --}}
@php
    $editing = $record !== null;
    $isUnit = $kind === 'unit';
    $module = $isUnit ? 'units' : 'networks';
    $singular = $isUnit ? 'unidade' : 'rede';
    $plural = $isUnit ? 'unidades' : 'redes';
    $heading = $editing ? $record->name : 'Cadastrar '.$singular;
    $unavailable = $isUnit && !$editing && $networks->isEmpty();
    $identification = $isUnit
        ? [
            ['network_id','Rede','select',null,'',2,true],
            ['name','Nome da unidade','text',255,'Ex.: Clínica Salvador',2,true],
            ['code','Código interno','text',50,'Ex.: SSA01',2,false,'O código deve ser único dentro da mesma rede.'],
            ['document','CNPJ / Documento','text',20,'00.000.000/0000-00',2,false],
        ]
        : [
            ['name','Nome da rede','text',255,'Ex.: Rede Saúde Vida',2,true],
            ['legal_name','Razão social','text',255,'Razão social da organização',2,false],
            ['document','CNPJ / Documento','text',20,'00.000.000/0000-00',2,false],
        ];
    $sections = [
        'identificacao' => ['Identificação', $identification],
        'contato' => ['Contato', [
            ['email','E-mail','email',255,$isUnit ? 'unidade@empresa.com.br' : 'contato@empresa.com.br',2,false],
            ['phone','Telefone','text',30,'(71) 99999-9999',2,false],
        ]],
    ];
    if ($isUnit) {
        $sections['endereco'] = ['Endereço', [
            ['postal_code','CEP','text',10,'00000-000',1,false],
            ['street','Logradouro','text',255,'Rua, avenida, praça...',3,false],
            ['number','Número','text',20,'Ex.: 125',1,false],
            ['complement','Complemento','text',255,'Sala, bloco, andar...',3,false],
            ['district','Bairro','text',255,'Ex.: Centro',1,false],
            ['city','Cidade','text',255,'Salvador',2,false],
            ['state','UF','text',2,'BA',1,false],
        ]];
    }
@endphp

<div id="var-cadastro" data-kind="{{ $kind }}">
    <div class="var-heading">
        <div>
            <a href="{{ route($module.'.index') }}">← Voltar para {{ $plural }}</a>
            <h1>{{ $heading }}</h1>
        </div>
        @if ($editing)
            <span class="var-state" data-active="{{ $record->active ? '1' : '0' }}">
                {{ ucfirst($singular) }} {{ $record->active ? 'ativa' : 'inativa' }}
            </span>
        @endif
    </div>

    @if ($errors->any())
        <div class="var-alert var-server-summary" role="alert">
            <strong>Verifique os dados informados.</strong>
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($unavailable)
        <div class="var-alert var-warning" role="alert">
            Não existem redes ativas disponíveis.
            @if (auth()->user()->hasPermission('network.manage'))
                <a href="{{ route('networks.create') }}">Cadastrar uma rede</a>
            @endif
        </div>
    @endif

    <form id="var-form" method="POST" action="{{ $editing ? route($module.'.update', $record) : route($module.'.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="var-tabs" role="tablist" aria-label="Cadastro de {{ $singular }}">
            @foreach ($sections as $sectionKey => $section)
                <button type="button" role="tab" id="var-tab-{{ $sectionKey }}"
                    aria-controls="var-panel-{{ $sectionKey }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $section[0] }}</button>
            @endforeach
        </div>

        @foreach ($sections as $sectionKey => $section)
            <section id="var-panel-{{ $sectionKey }}" role="tabpanel" aria-labelledby="var-tab-{{ $sectionKey }}">
                <h2 class="var-panel-label">{{ $section[0] }}</h2>
                <div class="var-fields">
                    @foreach ($section[1] as $field)
                        @php
                            [$key, $label, $type, $max, $placeholder, $span, $required] = $field;
                            $hint = $field[7] ?? null;
                            $value = old($key, data_get($record, $key));
                        @endphp
                        <div class="var-field var-span-{{ $span }}">
                            <label for="{{ $key }}">{{ $label }}{{ $required ? ' *' : '' }}</label>
                            @if ($type === 'select')
                                <select id="{{ $key }}" name="{{ $key }}" required
                                    @error($key) aria-invalid="true" aria-describedby="var-error-{{ $key }}" @enderror>
                                    <option value="">Selecione uma rede</option>
                                    @foreach ($networks as $network)
                                        <option value="{{ $network->id }}" @selected((string) $value === (string) $network->id)>{{ $network->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="{{ $key }}" name="{{ $key }}" type="{{ $type }}"
                                    maxlength="{{ $max }}" value="{{ $value }}" placeholder="{{ $placeholder }}"
                                    @if ($required) required @endif
                                    @if ($key === 'phone') inputmode="tel" @endif
                                    @if ($key === 'postal_code') inputmode="numeric" @endif
                                    @error($key) aria-invalid="true" aria-describedby="var-error-{{ $key }}" @enderror>
                            @endif
                            @if ($hint)
                                <p class="var-hint" id="var-hint-{{ $key }}">{{ $hint }}</p>
                            @endif
                            @error($key)
                                <p class="var-error" id="var-error-{{ $key }}">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="var-actions">
            <span class="var-note">* Campo obrigatório @if ($editing) · Cadastro #{{ $record->id }} @endif</span>
            <a href="{{ route($module.'.index') }}">Cancelar</a>
            <button type="submit" class="var-save" @disabled($unavailable)>{{ $editing ? 'Salvar alterações' : 'Cadastrar '.$singular }}</button>
        </div>
    </form>
</div>

<style>
#var-cadastro{color:#0f172a;width:100%;min-width:0;font-size:14px;line-height:1.45}
#var-cadastro [hidden]{display:none!important}
#var-cadastro .var-heading,#var-cadastro .var-tabs,#var-cadastro .var-actions{display:flex;align-items:center;flex-wrap:wrap;gap:12px}
#var-cadastro .var-heading{justify-content:space-between;margin-bottom:16px}
#var-cadastro .var-heading>div{min-width:0}
#var-cadastro .var-heading a{color:#047857;font-weight:500}
#var-cadastro .var-heading a:hover{text-decoration:underline}
#var-cadastro h1{font-size:24px;line-height:1.3;font-weight:600;margin:8px 0 0;overflow-wrap:anywhere}
#var-cadastro .var-state{font-weight:500;color:#475569;background:#f1f5f9;border-radius:30px;padding:5px 12px;font-size:12px}
#var-cadastro .var-state[data-active="1"]{color:#047857;background:#ecfdf5}
#var-cadastro form{background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 1px 3px #0f172a0d;min-width:0}
#var-cadastro .var-tabs{position:sticky;top:var(--vt-topo-altura,80px);z-index:12;background:#fff;border-radius:12px 12px 0 0;border-bottom:1px solid #e2e8f0;gap:4px;padding:8px 16px}
#var-cadastro button,#var-cadastro .var-actions a{font-size:14px;cursor:pointer;border-radius:8px;font-weight:600;padding:9px 15px;line-height:20px}
#var-cadastro .var-tabs button{color:#475569;padding:8px 12px;white-space:normal}
#var-cadastro .var-tabs button:hover{background:#f1f5f9}
#var-cadastro .var-tabs button[aria-selected=true]{background:#ecfdf5;color:#047857}
#var-cadastro :is(a,button):focus-visible{outline:2px solid #059669;outline-offset:2px}
#var-cadastro section{padding:20px;scroll-margin:110px}
#var-cadastro .var-panel-label{font-weight:600;margin-bottom:14px}
#var-cadastro.var-ready .var-panel-label{display:none}
#var-cadastro .var-fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
#var-cadastro .var-field{min-width:0}
#var-cadastro .var-span-2{grid-column:span 2}
#var-cadastro .var-span-3{grid-column:span 3}
#var-cadastro label{display:block;color:#334155;margin-bottom:6px;font-weight:500}
#var-cadastro :is(select,input:not([type=hidden])){box-sizing:border-box;background:#fff;border:1px solid #cbd5e1;border-radius:8px;display:block;width:100%;min-width:0;font-size:14px;height:42px;padding:9px 12px;color:#0f172a}
#var-cadastro input::placeholder{color:#8492a6;opacity:1}
#var-cadastro :is(input,select):focus{border-color:#059669;box-shadow:0 0 0 3px #d1fae5;outline:0}
#var-cadastro :is(#state,#code){text-transform:uppercase}
#var-cadastro .var-hint{color:#64748b;font-size:12px;margin-top:5px}
#var-cadastro .var-error{color:#b91c1c;font-size:13px;margin:5px 0 0;overflow-wrap:anywhere}
#var-cadastro .var-alert{background:#fef2f2;color:#991b1b;padding:12px 16px;margin-bottom:14px;border:1px solid #fecaca;border-radius:10px;overflow-wrap:anywhere}
#var-cadastro .var-alert p{margin:4px 0}
#var-cadastro .var-warning{background:#fffbeb;color:#92400e;border-color:#fde68a}
#var-cadastro .var-warning a{font-weight:600;text-decoration:underline}
#var-cadastro .var-actions{position:sticky;bottom:0;z-index:11;padding:12px 18px;justify-content:flex-end;background:#f8fafc;border-top:1px solid #e2e8f0;border-radius:0 0 12px 12px}
#var-cadastro .var-actions a{background:#fff;color:#334155;border:1px solid #cbd5e1;font-weight:500}
#var-cadastro .var-actions a:hover{background:#f1f5f9}
#var-cadastro .var-save{background:#047857;color:#fff;border:1px solid #047857}
#var-cadastro .var-save:hover{background:#065f46}
#var-cadastro .var-save:disabled{cursor:not-allowed;opacity:.55}
#var-cadastro .var-note{margin-right:auto;color:#64748b;font-size:12px}
#var-cadastro .var-tabs button[data-pending]{color:#991b1b;background:#fff1f2}
#var-cadastro .var-tabs button[data-pending]::after{content:attr(data-pending);display:inline-block;background:#b91c1c;color:white;border-radius:16px;padding:1px 6px;font-size:12px;margin-left:6px}
#var-cadastro .var-tabs button[data-pending][aria-selected=true]{box-shadow:inset 0 -3px #b91c1c}
#var-cadastro [aria-invalid=true]{border-color:#dc2626!important;outline:1px solid #dc2626!important;scroll-margin:110px}
#var-cadastro .var-notice{position:fixed;z-index:9999;right:1rem;top:calc(var(--vt-topo-altura,80px) + 12px);width:min(26rem,calc(100vw - 2rem));border:1px solid #fca5a5;border-radius:12px;display:flex;gap:12px;align-items:center;padding:14px 16px;background:#fff1f2;color:#991b1b;box-shadow:0 6px 22px #0002;font-size:14px}
#var-cadastro .var-notice button{margin-left:auto;font-size:22px;padding:0 6px;background:transparent}
@media(max-width:1150px){#var-cadastro .var-fields{grid-template-columns:repeat(2,minmax(0,1fr))}#var-cadastro .var-span-3{grid-column:span 2}}
@media(max-height:780px){#var-cadastro section{padding:14px 18px}#var-cadastro .var-fields{gap:10px 16px}#var-cadastro .var-heading{margin-bottom:10px}}
@media(max-width:680px){
 #var-cadastro .var-fields{grid-template-columns:minmax(0,1fr)}
 #var-cadastro :is(.var-span-2,.var-span-3){grid-column:auto}
 #var-cadastro section{padding:14px}
 #var-cadastro .var-tabs{position:static;padding:8px}
 #var-cadastro .var-tabs button{font-size:13px;padding:7px 9px}
 #var-cadastro .var-actions{gap:6px;padding:10px}
 #var-cadastro .var-note{flex-basis:100%}
 #var-cadastro .var-actions :is(a,button){padding:8px;font-size:13px}
}
</style>

<script>
(() => {
    'use strict';
    const root = document.getElementById('var-cadastro');
    if (!root || root.dataset.bound) return;
    const form = root.querySelector('#var-form');
    const tabs = Array.from(root.querySelectorAll('[role=tab]'));
    const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls')));
    const fields = Array.from(form.querySelectorAll('input:not([type=hidden]),select'));
    const save = form.querySelector('.var-save');
    const server = new Map(), notes = new Map();
    const originalText = save.textContent;
    const initiallyDisabled = save.disabled;
    let attempted = false, saving = false, active = 0;

    function selectTab(index, focus = false) {
        if (index < 0 || index >= tabs.length) return;
        active = index;
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', String(i === active));
            tab.tabIndex = i === active ? 0 : -1;
            panels[i].hidden = i !== active;
        });
        if (focus) tabs[index].focus();
    }
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => selectTab(i));
        tab.addEventListener('keydown', e => {
            const next = {ArrowLeft:(i+tabs.length-1)%tabs.length,ArrowRight:(i+1)%tabs.length,Home:0,End:tabs.length-1};
            if (Object.hasOwn(next, e.key)) {e.preventDefault();selectTab(next[e.key],true);}
        });
    });
    for (const field of fields) {
        let note = document.getElementById('var-error-' + field.id);
        if (note) server.set(field, note.textContent.trim());
        else {
            note = document.createElement('p');
            note.className = 'var-error';
            note.id = 'var-error-' + field.id;
            note.hidden = true;
            field.after(note);
        }
        notes.set(field, note);
    }

    function issue(field) {
        // O servidor continua sendo a autoridade. Nenhuma validação de CPF/CNPJ/CEP
        // foi adicionada: o formulário original não exigia formatos específicos.
        if (server.has(field)) return server.get(field);
        const value = field.value.trim();
        if (!value) {
            if (!field.required) return '';
            return field.name === 'network_id' ? 'Selecione uma rede.' :
                'Informe o nome da ' + (root.dataset.kind === 'unit' ? 'unidade.' : 'rede.');
        }
        if (field.validity.typeMismatch && field.type === 'email') return 'Informe um e-mail válido, como contato@empresa.com.br.';
        if (field.maxLength >= 0 && field.value.length > field.maxLength) return 'Informe até ' + field.maxLength + ' caracteres.';
        // A regra atual do servidor exige exatamente dois caracteres quando UF é preenchida.
        if (field.name === 'state' && value.length !== 2) return 'Informe a UF com dois caracteres, como BA.';
        if (!field.validity.valid) return 'Confira o valor informado.';
        return '';
    }
    function paint() {
        const invalid = [];
        for (const field of fields) {
            const note = notes.get(field), reason = issue(field);
            note.textContent = reason;
            note.hidden = !reason;
            if (reason) {invalid.push(field);field.setAttribute('aria-invalid','true');}
            else field.removeAttribute('aria-invalid');
            const descriptions = [];
            if (document.getElementById('var-hint-' + field.id)) descriptions.push('var-hint-' + field.id);
            if (reason) descriptions.push(note.id);
            if (descriptions.length) field.setAttribute('aria-describedby',descriptions.join(' '));
            else field.removeAttribute('aria-describedby');
        }
        tabs.forEach((tab,i) => {
            const count = invalid.filter(field => panels[i].contains(field)).length;
            if (count) tab.dataset.pending = count;
            else delete tab.dataset.pending;
            tab.setAttribute('aria-label',tab.textContent.trim()+(count ? ', pendências: '+count : ''));
        });
        return invalid;
    }
    function reveal(invalid) {
        if (!invalid.length) return;
        const first = invalid[0];
        selectTab(panels.findIndex(panel => panel.contains(first)));
        root.querySelector('.var-notice')?.remove();
        const notice = document.createElement('div'), text = document.createElement('span'), close = document.createElement('button');
        notice.className = 'var-notice';notice.setAttribute('role','alert');
        text.textContent = (invalid.length > 1 ? 'Confira os campos sinalizados. ' : '') + notes.get(first).textContent;
        close.type = 'button';close.textContent = '×';close.setAttribute('aria-label','Fechar aviso');
        close.onclick = () => notice.remove();
        notice.append(text, close);root.append(notice);
        setTimeout(() => notice.remove(), 5500);
        first.focus({preventScroll:true});
        first.scrollIntoView({block:'center'});
    }
    function refresh(e) {
        if (!attempted || !notes.has(e.target)) return;
        server.delete(e.target);
        // O código de unidade é validado em conjunto com a rede.
        if (e.target.name === 'network_id') {
            const code = form.elements.namedItem('code');
            if (code) server.delete(code);
        }
        paint();
        root.querySelector('.var-notice')?.remove();
    }
    root.dataset.bound = '1';
    root.classList.add('var-ready');
    selectTab(0);
    form.noValidate = true;
    if (server.size) {attempted = true;reveal(paint());}
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    form.addEventListener('submit', e => {
        if (saving || initiallyDisabled) {e.preventDefault();return;}
        attempted = true;
        const invalid = paint();
        if (invalid.length) {e.preventDefault();reveal(invalid);return;}
        saving = true;save.disabled = true;save.textContent = 'Salvando…';
    });
    window.addEventListener('pageshow', () => {
        saving = false;save.disabled = initiallyDisabled;save.textContent = originalText;
    });
})();
</script>
