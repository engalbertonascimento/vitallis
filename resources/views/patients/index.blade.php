@extends('layouts.app')

@section('title', 'Pacientes | Vitallis')
@section('header', 'Pacientes')
@section('subtitle', 'Cadastro e gerenciamento de pacientes')

@section('content')

<div id="vp-list" class="space-y-6">

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <h1 class="text-2xl font-semibold text-slate-900">
                Pacientes
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Consulte os pacientes disponíveis no seu contexto de acesso.
            </p>
        </div>

        @if(auth()->user()->hasPermission('patients.create'))

            <a
                href="{{ route('patients.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800"
            >
                Novo paciente
            </a>

        @endif

    </div>


    {{-- Erros --}}
    @if($errors->any())

        <div class="rounded-xl border border-red-200 bg-red-50 p-4">

            @foreach($errors->all() as $error)
                <p class="text-sm text-red-700">
                    {{ $error }}
                </p>
            @endforeach

        </div>

    @endif


    {{-- Pesquisa / filtro --}}
    <div class="vp-search rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

        <form
            method="GET"
            action="{{ route('patients.index') }}"
            class="grid grid-cols-1 gap-3 lg:grid-cols-12"
        >

            <input type="hidden" name="por_pagina" value="{{ $patients->perPage() }}">
            {{-- Pesquisa --}}
            <div class="lg:col-span-6">

                <label
                    for="search"
                    class="sr-only"
                >
                    Pesquisar paciente
                </label>

                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Nome, nome social, CPF, CNS, telefone ou e-mail..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                >

            </div>


            {{-- Rede --}}
            <div class="lg:col-span-3">

                <label
                    for="network_id"
                    class="sr-only"
                >
                    Rede
                </label>

                <select
                    id="network_id"
                    name="network_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                >

                    <option value="">
                        Todas as redes acessíveis
                    </option>

                    @foreach($networks as $network)

                        <option
                            value="{{ $network->id }}"
                            @selected(
                                (string) $networkId
                                ===
                                (string) $network->id
                            )
                        >
                            {{ $network->name }}
                        </option>

                    @endforeach

                </select>

            </div>


            {{-- Ações --}}
            <div class="flex gap-2 lg:col-span-3">

                <button
                    type="submit"
                    class="flex-1 rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Pesquisar
                </button>

                @if($search !== '' || $networkId)

                    <a
                        href="{{ route('patients.index') }}"
                        class="flex items-center justify-center rounded-lg px-3 py-3 text-sm text-slate-500 hover:text-slate-900"
                    >
                        Limpar
                    </a>

                @endif

            </div>

        </form>

    </div>


    {{-- Tabela --}}
    <div data-size="{{ $patients->perPage() }}" data-page="{{ $patients->currentPage() }}" data-total="{{ $patients->total() }}" class="vp-table overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="overflow-x-auto">

            <table class="min-w-full divide-y divide-slate-200">

                <thead class="bg-slate-50">

                    <tr>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Paciente
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Documento
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Nascimento
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Rede
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Status
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Ações
                        </th>

                    </tr>

                </thead>


                <tbody class="divide-y divide-slate-100 bg-white">

                    @forelse($patients as $patient)

                        <tr class="hover:bg-slate-50">

                            {{-- Paciente --}}
                            <td class="px-6 py-4">

                                <div class="flex items-center gap-3">

                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-semibold text-emerald-700">
                                        {{ mb_strtoupper(mb_substr(preg_replace('/^\[DEMO\]\s*/i', '', $patient->name), 0, 1)) }}
                                    </div>

                                    <div>

                                        <a
                                            href="{{ route('patients.show', $patient) }}"
                                            title="Abrir ficha de {{ $patient->name }}" class="font-medium text-slate-900 hover:text-emerald-700"
                                        >
                                            {{ $patient->name }}
                                        </a>

                                        @php
                                            $patientInfo = collect([
                                                $patient->social_name ? 'Nome social: '.$patient->social_name : null,
                                                $patient->mobile_phone ?: $patient->phone,
                                            ])->filter()->implode(' · ');
                                        @endphp
                                        @if ($patientInfo !== '')
                                            <p class="text-xs text-slate-500" title="{{ $patientInfo }}">{{ $patientInfo }}</p>
                                        @endif

                                    </div>

                                </div>

                            </td>


                            {{-- Documento --}}
                            <td class="px-6 py-4">

                                @if($patient->cpf)

                                    <p class="text-sm text-slate-700">
                                        CPF: {{ $patient->cpf }}
                                    </p>

                                @endif

                                @if($patient->cns)

                                    <p class="mt-1 text-xs text-slate-500">
                                        CNS: {{ $patient->cns }}
                                    </p>

                                @endif

                                @if(!$patient->cpf && !$patient->cns)

                                    <span class="text-sm text-slate-400">
                                        Não informado
                                    </span>

                                @endif

                            </td>


                            {{-- Nascimento --}}
                            <td class="px-6 py-4">

                                @if($patient->birth_date)

                                    <p class="text-sm text-slate-700">
                                        {{ $patient->birth_date->format('d/m/Y') }}
                                    </p>

                                @else

                                    <span class="text-sm text-slate-400">
                                        Não informado
                                    </span>

                                @endif

                            </td>


                            {{-- Redes --}}
                            <td class="px-6 py-4">

                                @php
                                    $patientNetworks = $patient->networks->values();
                                @endphp
                                @if ($patientNetworks->count() > 1)
                                    <button type="button" class="vp-pill vp-toggle"
                                        popovertarget="vp-net-{{ $patient->id }}"
                                        aria-label="Ver redes de {{ $patient->name }}">
                                        <span>{{ $patientNetworks->first()->name }}</span>
                                        <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                    <section id="vp-net-{{ $patient->id }}" popover="auto" class="vp-panel" aria-label="Redes de {{ $patient->name }}">
                                        <header>
                                            <strong>Redes ({{ $patientNetworks->count() }})</strong>
                                            <button type="button" popovertarget="vp-net-{{ $patient->id }}" popovertargetaction="hide" aria-label="Fechar">×</button>
                                        </header>
                                        <ul>
                                            @foreach ($patientNetworks as $patientNetwork)
                                                <li>{{ $patientNetwork->name }}</li>
                                            @endforeach
                                        </ul>
                                    </section>
                                @elseif ($patientNetworks->isNotEmpty())
                                    <span class="vp-pill" title="{{ $patientNetworks->first()->name }}"><span>{{ $patientNetworks->first()->name }}</span></span>
                                @else
                                    <span class="text-sm text-slate-400">Sem vínculo</span>
                                @endif

                            </td>


                            {{-- Status --}}
                            <td class="px-6 py-4">

                                @if($patient->active)

                                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                        Ativo
                                    </span>

                                @else

                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                        Inativo
                                    </span>

                                @endif

                            </td>


                            {{-- Ações --}}
                            <td class="px-6 py-4">

                                <div class="flex items-center justify-end gap-2">




                                    @if(auth()->user()->hasPermission('patients.update'))

                                        <a
                                            href="{{ route('patients.edit', $patient) }}"
                                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                                        >
                                            Editar
                                        </a>


                                        <form
                                            method="POST"
                                            action="{{ route('patients.toggle-status', $patient) }}"
                                        >

                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="rounded-lg px-3 py-2 text-sm font-medium transition
                                                {{
                                                    $patient->active
                                                        ? 'text-red-600 hover:bg-red-50'
                                                        : 'text-emerald-700 hover:bg-emerald-50'
                                                }}"
                                            >
                                                {{ $patient->active ? 'Desativar' : 'Ativar' }}
                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="6"
                                class="px-6 py-16 text-center"
                            >

                                <p class="font-medium text-slate-700">
                                    Nenhum paciente encontrado
                                </p>

                                <p class="mt-1 text-sm text-slate-500">
                                    Nenhum paciente está disponível no seu contexto de acesso.
                                </p>


                                @if(auth()->user()->hasPermission('patients.create'))

                                    <a
                                        href="{{ route('patients.create') }}"
                                        class="mt-5 inline-flex rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800"
                                    >
                                        Cadastrar primeiro paciente
                                    </a>

                                @endif

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>
{{-- vitallis-pacientes-acoes-v1 --}}
<style>
#vp-list [data-vt-no-actions]{display:none!important}
#vp-list table:not(:has(tbody td:nth-child(6) :is(a[href],button,input[type=submit],input[type=button],[role=button]))) :is(th,td):nth-child(6){display:none!important}
#vp-list table:has(th[data-vt-no-actions]){min-width:744px}
</style>
<script>
(() => {
  function update(table){
    const head=table.tHead?.rows[0];
    if(!head)return;
    const index=Array.from(head.cells).findIndex(c=>c.textContent.trim().normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase()==='acoes');
    if(index<0)return;
    const rows=Array.from(table.tBodies).flatMap(b=>Array.from(b.rows));
    const cells=rows.filter(row=>row.cells.length===head.cells.length).map(row=>row.cells[index]);
    const active=cells.some(cell=>Array.from(cell.querySelectorAll('a[href],button,input[type=submit],input[type=button],[role=button]')).some(el=>{
      if(el.matches(':disabled,[aria-disabled="true"]'))return false;
      for(let n=el;n&&n!==cell;n=n.parentElement){
        if(n.hidden||n.classList.contains('hidden')||n.style.display==='none'||n.style.visibility==='hidden')return false;
      }
      return true;
    }));
    for(const c of [head.cells[index],...cells]){
      if(!active)c.setAttribute('data-vt-no-actions','');
      else c.removeAttribute('data-vt-no-actions');
    }
    for(const row of rows){
      const c=row.cells[0];
      if(row.cells.length===1&&c&&(c.colSpan===head.cells.length||c.hasAttribute('data-vt-span'))){
        c.setAttribute('data-vt-span','');
        c.colSpan=head.cells.length-(active?0:1);
      }
    }
  }
  function init(){
    const root=document.querySelector('#vp-list');
    if(!root||root.dataset.vtActionCheck)return;
    root.dataset.vtActionCheck='1';
    const run=()=>root.querySelectorAll('table').forEach(update);
    run();
    new MutationObserver(run).observe(root,{childList:true,subtree:true,attributes:true,attributeFilter:['class','hidden','disabled','aria-disabled','style']});
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();

</script>


        </div>


        <nav class="vp-pages" aria-label="Páginas de pacientes">
            <span>{{ $patients->firstItem() ?? 0 }}–{{ $patients->lastItem() ?? 0 }} de {{ $patients->total() }}</span>
            <div>
                @if ($patients->onFirstPage())
                    <span aria-disabled="true">Anterior</span>
                @else
                    <a href="{{ $patients->previousPageUrl() }}">Anterior</a>
                @endif
                <span aria-current="page">{{ $patients->currentPage() }} / {{ $patients->lastPage() }}</span>
                @if ($patients->hasMorePages())
                    <a href="{{ $patients->nextPageUrl() }}">Próxima</a>
                @else
                    <span aria-disabled="true">Próxima</span>
                @endif
            </div>
        </nav>
    </div>
</div>
<style>
#vp-list { --vp-row: 60px; }
#vp-list .vp-search { padding: 12px 16px; margin-block: 14px; }
#vp-list .vp-search :is(input,select,button,a) { padding-block: 9px; }
#vp-list .vp-table { margin-block: 0; }
#vp-list table { width:100%; table-layout:fixed; min-width: 930px; }
#vp-list th { height:40px; padding:6px 14px; }
#vp-list th:nth-child(2) {width:165px}
#vp-list th:nth-child(3) {width:125px}
#vp-list th:nth-child(4) {width:20%}
#vp-list th:nth-child(5) {width:94px}
#vp-list th:nth-child(6) {width:186px}
#vp-list td:first-child a {display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#vp-list td:first-child a:hover {text-decoration:underline}
#vp-list td:nth-child(2) p {font-size:12px;margin:0;white-space:nowrap}
#vp-list td:nth-child(3) :is(p,span) {font-size:13px}
#vp-list td:last-child form {margin:0}
#vp-list .vp-search form {align-items:center}
#vp-list .vp-search :is(input,select,button,a) {height:42px}
#vp-list td:not([colspan]) {height:var(--vp-row);padding:4px 14px;font-size:14px;line-height:19px}
#vp-list td:first-child .rounded-full {width:34px;height:34px;flex:none}
#vp-list td:first-child div {min-width:0}
#vp-list td:first-child p {white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin:0}
#vp-list td:first-child p+p {font-size:13px}
#vp-list td:last-child :is(button,a) {padding:6px 9px;white-space:nowrap}
#vp-list .vp-pill {display:inline-flex;align-items:center;max-width:100%;gap:6px;border-radius:99px;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:600;padding:4px 10px;vertical-align:middle}
#vp-list .vp-pill span {overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#vp-list .vp-toggle {cursor:pointer}
#vp-list .vp-toggle:hover {background:#dbeafe}
#vp-list .vp-toggle svg {flex:none}
#vp-list .vp-toggle:has(+ :popover-open) svg {transform:rotate(180deg)}
#vp-list .vp-panel {position:fixed;inset:auto;margin:0;background:white;color:#334155;border:1px solid #dbe4eb;border-radius:12px;width:min(320px,calc(100vw - 24px));max-height:min(340px,70vh);overflow:auto;box-shadow:0 12px 30px #0f172a20;text-align:left;white-space:normal;overflow-wrap:anywhere}
#vp-list .vp-panel header {display:flex;justify-content:space-between;align-items:center;font-size:13px;padding:8px 16px;background:#f8fafc;position:sticky;top:0}
#vp-list .vp-panel button {cursor:pointer;font-size:20px;padding:3px 6px}
#vp-list .vp-panel li {padding:10px 16px;border-top:1px solid #e2e8f0}
#vp-list .vp-panel li strong {color:#047857;font-size:13px}
#vp-list .vp-panel small {font-size:12px;color:#64748b}
#vp-list .vp-pages, #vp-list .vp-pages div {display:flex;align-items:center;gap:10px}
#vp-list .vp-pages {justify-content:space-between;min-height:50px;padding:6px 14px;border-top:1px solid #e2e8f0;color:#475569;font-size:13px}
#vp-list .vp-pages :is(a,[aria-disabled]) {padding:6px 10px;border:1px solid #dbe4eb;border-radius:7px}
#vp-list .vp-pages a {color:#047857;font-weight:600}
#vp-list .vp-pages a:hover {background:#ecfdf5}
#vp-list [aria-disabled] {opacity:.5}
#vp-list :is(a,button):focus-visible {outline:2px solid #059669;outline-offset:2px}
@media(max-height:780px) {
    #vp-list {--vp-row:54px}
    #vp-list .vp-search {padding:8px 12px;margin-block:10px}
    #vp-list h1+p {display:none}
}
@media(max-width:740px) {
    #vp-list .vp-pages {flex-wrap:wrap;justify-content:center}
}
</style>
<script>
(() => {
    const root = document.getElementById('vp-list');
    const table = () => root.querySelector('.vp-table');
    const dismiss = () => root.querySelector('.vp-panel:popover-open')?.hidePopover();
    root.addEventListener('toggle', event => {
        const panel = event.target;
        if (!panel.matches('.vp-panel') || event.newState !== 'open') return;
        const b = panel.previousElementSibling.getBoundingClientRect();
        const below = innerHeight - b.bottom - 16, above = b.top - 16;
        const up = below < Math.min(300,panel.scrollHeight) && above > below;
        panel.style.maxHeight = Math.min(340,Math.max(80,up ? above : below)) + 'px';
        panel.style.left = Math.max(10,Math.min(b.left,innerWidth-panel.offsetWidth-12))+'px';
        panel.style.top = (up ? b.top-panel.offsetHeight-6 : b.bottom+6)+'px';
    }, true);
    let timer, pending;
    async function fit() {
        const box = table();
        const old = Number(box.dataset.size), total = Number(box.dataset.total);
        const input = root.querySelector('input[name="por_pagina"]');
        input.value=old;
        if (!total) return;
        const head = box.querySelector('thead');
        const bottom = head.getBoundingClientRect().bottom + window.scrollY;
        const extra = parseFloat(getComputedStyle(root.parentElement).paddingBottom)||0;
        const footer = box.querySelector('.vp-pages').offsetHeight;
        const row = Math.max(parseFloat(getComputedStyle(root).getPropertyValue('--vp-row')),
            ...Array.from(box.querySelectorAll('tbody tr:not(:has([colspan]))'), tr=>tr.getBoundingClientRect().height));
        const wrap=head.closest('table').parentElement;
        const bar=wrap.offsetHeight-wrap.clientHeight;
        const n = Math.max(1,Math.min(30,Math.floor((innerHeight-bottom-footer-extra-bar-12)/row)));
        if (n === old || (total <= old && total <= n && Number(box.dataset.page)===1)) return;
        const url = new URL(location.href);
        const start = Math.min(total-1,(Number(box.dataset.page)-1)*old);
        url.searchParams.set('por_pagina',n);
        url.searchParams.set('page',1+Math.floor(start/n));
        pending = new AbortController();
        try {
            const res = await fetch(url,{signal:pending.signal,headers:{'Accept':'text/html'}});
            if (!res.ok || res.redirected) return;
            const next = new DOMParser().parseFromString(await res.text(),'text/html').querySelector('#vp-list .vp-table');
            if (!next || Number(next.dataset.size)!==n || !box.isConnected) return;
            box.replaceWith(next);
            input.value=n;
            history.replaceState(history.state,'',url);
        } catch(e) {
            if (e.name !== 'AbortError') console.warn('Paginação padrão mantida.',e);
        }
    }
    function queueFit() {
        pending?.abort();
        clearTimeout(timer);
        timer=setTimeout(fit,160);
    }
    window.addEventListener('resize',()=>{dismiss();queueFit();});
    document.addEventListener('scroll',e=>{
        if(!e.target.closest?.('.vp-panel')) dismiss();
    },true);
    document.fonts.ready.then(queueFit);
})();
</script>

@endsection
