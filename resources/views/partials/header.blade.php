@php
    $user = auth()->user();

    $work = request()->attributes->get('work.current');
@endphp

<style id="vt-topo-fixo">
header[data-context-header]{position:sticky;top:0;z-index:40;align-self:stretch;overflow:visible;background-color:#fff}
html{scroll-padding-top:var(--vt-topo-altura,90px)}
</style>
<script>
(()=>{
 const setup=()=>{
    const header=document.querySelector('header[data-context-header]');
    if(!header)return;
    const sync=()=>document.documentElement.style.setProperty('--vt-topo-altura',(Math.ceil(header.getBoundingClientRect().height)+8)+'px');
    sync();
    if(window.ResizeObserver)new ResizeObserver(sync).observe(header);
    else window.addEventListener('resize',sync);
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',setup,{once:true});
 else setup();
})();
</script>
<header
    class="min-h-20 border-b border-slate-200 bg-white px-6 lg:px-8"
    data-context-header
>

    <div class="flex min-h-20 items-center justify-between gap-6">

        {{-- =====================================================
             TÍTULO
        ====================================================== --}}
        <div class="min-w-0">

            <h2 class="font-semibold text-slate-900">
                @yield('header', 'Vitallis')
            </h2>

            @hasSection('subtitle')
                <p class="text-sm text-slate-500">
                    @yield('subtitle')
                </p>
            @endif

        </div>


        {{-- =====================================================
             CONTEXTO + USUÁRIO
        ====================================================== --}}
        @include('partials.patient-quick-search')

        <div class="flex items-center gap-4 lg:gap-6">


            @if($work?->unit_id)
                <div class="hidden md:block text-right" style="max-width:230px">
                    <div class="text-sm font-medium text-slate-900">{{ $work->unit_name }}</div>
                    <div class="text-xs text-slate-500">{{ $work->location_name ?: $work->network_name }}</div>
                </div>
            @endif
            {{-- =================================================
                 USUÁRIO
            ================================================== --}}
            <style>
                #vit-profile {position:relative;flex-shrink:0}
                #vit-profile summary {display:flex;align-items:center;gap:12px;cursor:pointer;list-style:none;border-radius:12px;padding:5px 6px;margin-right:-6px}
                #vit-profile summary::-webkit-details-marker {display:none}
                #vit-profile summary:hover,#vit-profile[open] summary {background:#f1f5f9}
                #vit-profile summary:focus-visible,#vit-profile a:focus-visible {outline:2px solid #047857;outline-offset:2px}
                #vit-profile .vit-options {position:absolute;right:0;top:calc(100% + 6px);z-index:60;background:white;border:1px solid #e2e8f0;box-shadow:0 8px 24px #0f172a1a;border-radius:12px;padding:5px;width:185px;max-width:85vw}
                #vit-profile a {display:block;border-radius:8px;padding:10px 14px;font-size:14px;font-weight:500;color:#0f172a}
                #vit-profile a:hover,#vit-profile a:focus-visible {color:#047857;background:#ecfdf5}
            </style>
            <style>
#vit-profile .vit-options form:has(.vit-sair){margin:4px 0 0;padding:4px 0 0;border-top:1px solid #e2e8f0}
#vit-profile .vit-sair{display:flex;align-items:center;gap:9px;width:100%;border:0;background:transparent;border-radius:8px;padding:10px 14px;color:#b91c1c;cursor:pointer;font:inherit;font-size:14px;font-weight:500}
#vit-profile .vit-sair:hover,#vit-profile .vit-sair:focus-visible{background:#fff1f2;color:#9f1239}
#vit-profile .vit-sair:focus-visible{outline:2px solid #047857;outline-offset:1px}
</style>
<details id="vit-profile">
                <summary aria-label="Opções do perfil de {{ $user->name }}">
                <span class="hidden text-right sm:block">

                    <span class="block text-sm font-medium text-slate-900">
                        {{ $user->name }}
                    </span>

                    <span class="block text-xs text-slate-500">

                        {{ $work?->role_name ?? 'Selecionar contexto' }}
                    </span>

                </span>


                {{-- Avatar --}}
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-semibold text-emerald-700"
                    title="{{ $user->email }}"
                >
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </span>
                </summary>
                <div class="vit-options">
                    <a id="vc-open" href="{{ route('context.index') }}" aria-haspopup="dialog" aria-controls="vc-dialog">Alterar contexto</a>
                    <a href="{{ route('password.change') }}">Alterar senha</a>
                    @if(\Illuminate\Support\Facades\Route::has('help-center.index'))
                        <style>@media(min-width:1024px){#vit-profile a.vh-mobile{display:none}}</style>
                        <a class="vh-mobile" href="{{ route('help-center.index') }}">Central de Ajuda</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="vit-sair">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M10 12h11m-5-5 5 5-5 5"/>
                            </svg>
                            Sair
                        </button>
        </form>
                </div>
            </details>
            <script>
            (() => {
                const profile = document.getElementById('vit-profile');
                function closeOutside(event) {
                    if (profile.open && !profile.contains(event.target)) profile.open = false;
                }
                document.addEventListener('click', closeOutside, true);
                document.addEventListener('focusin', closeOutside);
                document.addEventListener('keydown', event => {
                    if (event.key === 'Escape' && profile.open) {
                        profile.open = false;
                        profile.querySelector('summary').focus();
                    }
                });
            })();
            </script>

        </div>

    </div>

</header>
@include('partials.work-context')
