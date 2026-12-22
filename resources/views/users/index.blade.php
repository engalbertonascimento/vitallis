@extends('layouts.app')

@section('title', 'Usuários | Vitallis')
@section('header', 'Usuários')
@section('subtitle', 'Gerenciamento de usuários e acessos')

@section('content')

<div id="vu-list" class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <h1 class="text-2xl font-semibold text-slate-900">
                Usuários
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Gerencie os usuários autorizados a acessar o Vitallis.
            </p>
        </div>

        @if(auth()->user()->hasPermission('users.create'))
            <a
                href="{{ route('users.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800"
            >
                Novo usuário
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


    {{-- Pesquisa --}}
    <div class="vu-search rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

        <form
            method="GET"
            action="{{ route('users.index') }}"
            class="flex flex-col gap-3 sm:flex-row"
        >

            <div class="flex-1">

                <label for="search" class="sr-only">
                    Pesquisar usuário
                </label>

                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Pesquisar por nome ou e-mail..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                >

            </div>

            <button
                type="submit"
                class="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                Pesquisar
            </button>

            @if($search !== '')
                <a
                    href="{{ route('users.index') }}"
                    class="flex items-center justify-center rounded-lg px-4 py-3 text-sm text-slate-500 hover:text-slate-900"
                >
                    Limpar
                </a>
            @endif

        </form>

    </div>


    {{-- Tabela --}}
    <div data-size="{{ $users->perPage() }}" data-page="{{ $users->currentPage() }}" data-total="{{ $users->total() }}" class="vu-table overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="overflow-x-auto">

            <table class="min-w-full divide-y divide-slate-200">

                <thead class="bg-slate-50">

                    <tr>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Usuário
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Função
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Contexto
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Status
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Ações
                        </th>

                    </tr>

                </thead>


                <tbody class="divide-y divide-slate-100">

                    @forelse($users as $item)

                        <tr class="hover:bg-slate-50">

                            {{-- Usuário --}}
                            <td class="px-6 py-4">

                                <div class="flex items-center gap-3">

                                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 font-semibold text-emerald-700">
                                        {{ mb_strtoupper(mb_substr(preg_replace('/^\[DEMO\]\s*/i', '', $item->name), 0, 1)) }}
                                    </div>

                                    <div>

                                        <p title="{{ $item->name }}" class="font-medium text-slate-900">
                                            {{ $item->name }}
                                        </p>

                                        <p class="mt-1 text-sm text-slate-500">
                                            {{ $item->email }}
                                        </p>

                                    </div>

                                </div>

                            </td>


                            <td class="px-6 py-4">
                                @php
                                    $links = $item->roles->values();
                                    $linkCount = $links->count();
                                @endphp
                                @if ($linkCount > 1)
                                    <button type="button" class="vu-pill vu-toggle"
                                        popovertarget="vu-roles-{{ $item->id }}"
                                        aria-label="Ver {{ $linkCount }} vínculos de {{ $item->name }}">
                                        <span>{{ $links->first()->name }}</span>
                                        <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                    <section id="vu-roles-{{ $item->id }}" popover="auto" class="vu-panel"
                                        aria-label="Vínculos de {{ $item->name }}">
                                        <header>
                                            <strong>Vínculos ativos ({{ $linkCount }})</strong>
                                            <button type="button" popovertarget="vu-roles-{{ $item->id }}" popovertargetaction="hide" aria-label="Fechar">×</button>
                                        </header>
                                        <ul>
                                            @foreach ($links as $link)
                                                <li>
                                                    <strong>{{ $link->name }}</strong>
                                                    @if ($link->pivot->unit_id)
                                                        <div>{{ $unitNames[$link->pivot->unit_id] ?? 'Unidade indisponível' }}</div>
                                                    @endif
                                                    @if ($link->pivot->network_id)
                                                        <small>{{ $networkNames[$link->pivot->network_id] ?? 'Rede indisponível' }}</small>
                                                    @elseif (!$link->pivot->unit_id)
                                                        <small>Acesso global</small>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </section>
                                @elseif ($linkCount === 1)
                                    <span class="vu-pill" title="{{ $links->first()->name }}"><span>{{ $links->first()->name }}</span></span>
                                @else
                                    <span class="text-sm text-slate-400">Sem função</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">
                                {{ $linkCount }} {{ $linkCount === 1 ? 'vínculo ativo' : 'vínculos ativos' }}
                                @if ($links->contains('slug', 'vitallis-admin'))
                                    <p class="text-xs text-emerald-700">Acesso global</p>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-6 py-4">

                                @if($item->active)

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

                                    @if(auth()->user()->hasPermission('users.update') && ($manageable[$item->id] ?? false))

                                        <a
                                            href="{{ route('users.edit', $item) }}"
                                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                                        >
                                            Editar
                                        </a>

                                        @if(auth()->id() !== $item->id)

                                            <form
                                                method="POST"
                                                action="{{ route('users.toggle-status', $item) }}"
                                            >
                                                @csrf
                                                @method('PATCH')

                                                <button
                                                    type="submit"
                                                    class="rounded-lg px-3 py-2 text-sm font-medium transition
                                                    {{
                                                        $item->active
                                                            ? 'text-red-600 hover:bg-red-50'
                                                            : 'text-emerald-700 hover:bg-emerald-50'
                                                    }}"
                                                >
                                                    {{ $item->active ? 'Desativar' : 'Ativar' }}
                                                </button>

                                            </form>

                                        @endif

                                    @else

                                        <span class="text-sm text-slate-400">
                                            Somente leitura
                                        </span>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="5"
                                class="px-6 py-16 text-center"
                            >

                                <p class="font-medium text-slate-700">
                                    Nenhum usuário encontrado
                                </p>

                                <p class="mt-1 text-sm text-slate-500">
                                    Cadastre um usuário para conceder acesso ao Vitallis.
                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        <nav class="vu-pages" aria-label="Páginas de usuários">
            <span>{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} de {{ $users->total() }}</span>
            <div>
                @if ($users->onFirstPage())
                    <span aria-disabled="true">Anterior</span>
                @else
                    <a href="{{ $users->previousPageUrl() }}">Anterior</a>
                @endif
                <span aria-current="page">{{ $users->currentPage() }} / {{ $users->lastPage() }}</span>
                @if ($users->hasMorePages())
                    <a href="{{ $users->nextPageUrl() }}">Próxima</a>
                @else
                    <span aria-disabled="true">Próxima</span>
                @endif
            </div>
        </nav>
    </div>
</div>
<style>
#vu-list { --vu-row: 60px; }
#vu-list .vu-search { padding: 12px 16px; margin-block: 14px; }
#vu-list .vu-search :is(input,button) { padding-block: 9px; }
#vu-list .vu-table { margin-block: 0; }
#vu-list table { width:100%; table-layout:fixed; min-width: 850px; }
#vu-list th { height:40px; padding:6px 14px; }
#vu-list th:nth-child(1) {width:31%}
#vu-list th:nth-child(2) {width:22%}
#vu-list th:nth-child(3) {width:16%}
#vu-list th:nth-child(4) {width:10%}
#vu-list th:nth-child(5) {width:21%}
#vu-list td:not([colspan]) {height:var(--vu-row);padding:4px 14px;font-size:14px;line-height:19px}
#vu-list td:first-child .rounded-full {width:34px;height:34px;flex:none}
#vu-list td:first-child div {min-width:0}
#vu-list td:first-child p {white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin:0}
#vu-list td:first-child p+p {font-size:13px}
#vu-list td:last-child :is(button,a) {padding:6px 9px;white-space:nowrap}
#vu-list .vu-pill {display:inline-flex;align-items:center;max-width:100%;gap:6px;border-radius:99px;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:600;padding:4px 10px;vertical-align:middle}
#vu-list .vu-pill span {overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#vu-list .vu-toggle {cursor:pointer}
#vu-list .vu-toggle:hover {background:#dbeafe}
#vu-list .vu-toggle svg {flex:none}
#vu-list .vu-toggle:has(+ :popover-open) svg {transform:rotate(180deg)}
#vu-list .vu-panel {position:fixed;inset:auto;margin:0;background:white;color:#334155;border:1px solid #dbe4eb;border-radius:12px;width:min(320px,calc(100vw - 24px));max-height:min(340px,70vh);overflow:auto;box-shadow:0 12px 30px #0f172a20;text-align:left;white-space:normal;overflow-wrap:anywhere}
#vu-list .vu-panel header {display:flex;justify-content:space-between;align-items:center;font-size:13px;padding:8px 16px;background:#f8fafc;position:sticky;top:0}
#vu-list .vu-panel button {cursor:pointer;font-size:20px;padding:3px 6px}
#vu-list .vu-panel li {padding:10px 16px;border-top:1px solid #e2e8f0}
#vu-list .vu-panel li strong {color:#047857;font-size:13px}
#vu-list .vu-panel small {font-size:12px;color:#64748b}
#vu-list .vu-pages, #vu-list .vu-pages div {display:flex;align-items:center;gap:10px}
#vu-list .vu-pages {justify-content:space-between;min-height:50px;padding:6px 14px;border-top:1px solid #e2e8f0;color:#475569;font-size:13px}
#vu-list .vu-pages :is(a,[aria-disabled]) {padding:6px 10px;border:1px solid #dbe4eb;border-radius:7px}
#vu-list .vu-pages a {color:#047857;font-weight:600}
#vu-list .vu-pages a:hover {background:#ecfdf5}
#vu-list [aria-disabled] {opacity:.5}
#vu-list :is(a,button):focus-visible {outline:2px solid #059669;outline-offset:2px}
@media(max-height:780px) {
    #vu-list {--vu-row:54px}
    #vu-list .vu-search {padding:8px 12px;margin-block:10px}
    #vu-list h1+p {display:none}
}
@media(max-width:740px) {
    #vu-list .vu-pages {flex-wrap:wrap;justify-content:center}
}
</style>
<script>
(() => {
    const root = document.getElementById('vu-list');
    const table = () => root.querySelector('.vu-table');
    const dismiss = () => root.querySelector('.vu-panel:popover-open')?.hidePopover();
    root.addEventListener('toggle', event => {
        const panel = event.target;
        if (!panel.matches('.vu-panel') || event.newState !== 'open') return;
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
        if (!total) return;
        const head = box.querySelector('thead');
        const bottom = head.getBoundingClientRect().bottom + window.scrollY;
        const extra = parseFloat(getComputedStyle(root.parentElement).paddingBottom)||0;
        const footer = box.querySelector('.vu-pages').offsetHeight;
        const row = parseFloat(getComputedStyle(root).getPropertyValue('--vu-row'));
        const n = Math.max(1,Math.min(30,Math.floor((innerHeight-bottom-footer-extra-20)/row)));
        if (n === old || (total <= old && total <= n)) return;
        const url = new URL(location.href);
        const start = Math.min(total-1,(Number(box.dataset.page)-1)*old);
        url.searchParams.set('por_pagina',n);
        url.searchParams.set('page',1+Math.floor(start/n));
        pending = new AbortController();
        try {
            const res = await fetch(url,{signal:pending.signal,headers:{'Accept':'text/html'}});
            if (!res.ok || res.redirected) return;
            const next = new DOMParser().parseFromString(await res.text(),'text/html').querySelector('#vu-list .vu-table');
            if (!next || Number(next.dataset.size)!==n || !box.isConnected) return;
            box.replaceWith(next);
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
        if(!e.target.closest?.('.vu-panel')) dismiss();
    },true);
    document.fonts.ready.then(queueFit);
})();
</script>

@endsection