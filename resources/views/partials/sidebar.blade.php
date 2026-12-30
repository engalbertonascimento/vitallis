@php
    $user = auth()->user();

    $assistencial = [
        [
            'label' => 'Pacientes',
            'route' => 'patients.index',
            'active' => 'patients.*',
            'permission' => 'patients.view',
        ],
        [
            'label' => 'Agenda',
            'route' => 'appointments.index',
            'active' => 'appointments.*',
            'permission' => 'appointments.view',
        ],
    ];

    $administracao = [
        [
            'label' => 'Usuários',
            'route' => 'users.index',
            'active' => 'users.*',
            'permission' => 'users.view',
        ],
        [
            'label' => 'Unidades',
            'route' => 'units.index',
            'active' => 'units.*',
            'permission' => 'unit.view',
        ],
        [
            'label' => 'Demais Cadastros',
            'route' => 'registries.index',
            'active' => 'registries.*',
            'permission' => null,
        ],
    ];

    $canSeeRegistries =
        $user->hasPermission('specialties.view') ||
        $user->hasPermission('service_locations.view');

    $canSeeRoles =
        $user->hasPermission('roles.view') ||
        $user->hasPermission('permissions.view') ||
        $user->hasPermission('unit_permissions.view');
@endphp

<style>
aside[data-vt-lateral]{
    position:sticky;top:0;align-self:flex-start;flex-shrink:0;
    height:100vh;height:100dvh;min-height:0;overflow:hidden;flex-direction:column;
}
aside[data-vt-lateral]>:not(nav){flex-shrink:0}
aside[data-vt-lateral]>nav{
    min-height:0;flex:1 1 0%;overflow-y:auto;overflow-x:hidden;
    overscroll-behavior-y:contain;scrollbar-width:thin;scrollbar-color:#45a68e transparent;
}
aside[data-vt-lateral]>nav::-webkit-scrollbar{width:6px}
aside[data-vt-lateral]>nav::-webkit-scrollbar-thumb{background:#45a68e;border-radius:6px}
aside[data-vt-lateral]>nav~div{margin-top:auto;padding-bottom:max(16px,env(safe-area-inset-bottom))}
aside[data-vt-lateral]>nav~div>div:last-child{margin-bottom:0}
aside[data-vt-lateral] .vt-menu-chevron{display:inline-block;flex:none;width:7px;height:7px;border-right:1.5px solid currentColor;border-bottom:1.5px solid currentColor;transform:rotate(-45deg);transition:transform .18s ease;margin-right:3px}
aside[data-vt-lateral] details[open]>summary .vt-menu-chevron{transform:rotate(45deg)}
aside[data-vt-lateral] summary::-webkit-details-marker{display:none}
/* VT Ajustes03: primeiro grupo visivel sem separador redundante. */
aside[data-vt-lateral]>nav>div:first-child.border-t{margin-top:0!important;padding-top:0!important;border-top:0!important}
</style>
<aside data-vt-lateral class="hidden lg:flex lg:w-64 xl:w-72 bg-emerald-800 text-white flex-col">

    <div class="h-20 flex items-center px-6 border-b border-emerald-700">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center font-bold text-xl">
                V
            </div>

            <div>
                <h1 class="text-xl font-semibold">Vitallis</h1>
                <p class="text-xs text-emerald-200">
                    Gestão Integrada em Saúde
                </p>
            </div>
        </div>
    </div>

    <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">



        {{-- DASHBOARD --}}
        @if(!\App\Services\PharmacyNavigation::isActive($user) && $user->hasPermission('dashboard.view'))
            <a href="{{ route('dashboard') }}"
               class="flex items-center rounded-lg px-4 py-3 text-sm transition
               {{ request()->routeIs('dashboard')
                    ? 'bg-emerald-700 font-medium'
                    : 'text-emerald-50 hover:bg-emerald-700' }}">
                Dashboard
            </a>
        @endif

        {{-- ASSISTENCIAL --}}
        @if(collect($assistencial)->contains(fn($item) => $user->hasPermission($item['permission'])))

            <div class="pt-4 mt-4 border-t border-emerald-700">
                <p class="px-4 mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-300">
                    Assistencial
                </p>
            </div>

            @foreach($assistencial as $item)
                @if($user->hasPermission($item['permission']))
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center rounded-lg px-4 py-3 text-sm transition
                       {{ request()->routeIs($item['active'])
                            ? 'bg-emerald-700 font-medium'
                            : 'text-emerald-50 hover:bg-emerald-700' }}">
                        {{ $item['label'] }}
                    </a>
                @endif
            @endforeach

        @endif

        @include('pharmacy.sidebar')

        {{-- ADMINISTRAÇÃO --}}
        @if(
            $user->hasPermission('warehouse.view') ||
            $user->hasPermission('assets.view') ||
            $user->hasPermission('users.view') ||
            $user->hasPermission('unit.view') ||
            $canSeeRoles ||
            $canSeeRegistries ||
            $user->isVitallisAdmin()
        )

            <div class="pt-4 mt-4 border-t border-emerald-700">
                <p class="px-4 mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-300">
                    Administração
                </p>
            </div>

            @foreach($administracao as $item)

                @php
                    $allowed = $item['permission']
                        ? $user->hasPermission($item['permission'])
                        : $canSeeRegistries;
                @endphp

                @if($allowed)
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center rounded-lg px-4 py-3 text-sm transition
                       {{ request()->routeIs($item['active'])
                            ? 'bg-emerald-700 font-medium'
                            : 'text-emerald-50 hover:bg-emerald-700' }}">
                        {{ $item['label'] }}
                    </a>
                @endif

            @endforeach

            {{-- Configuracoes da Unidade --}}
            @php
                $canSeeUnitSettings = $user->isVitallisAdmin()
                    || $user->hasRole('network-admin')
                    || $user->hasRole('unit-manager');
            @endphp

            @if($canSeeUnitSettings)
                <a href="{{ route('unit-settings.index') }}"
                   class="flex items-center rounded-lg px-4 py-3 text-sm transition
                   {{ request()->routeIs('unit-settings.*')
                        ? 'bg-emerald-700 font-medium'
                        : 'text-emerald-50 hover:bg-emerald-700' }}">
                    Configurações da Unidade
                </a>
            @endif

            {{-- Almoxarifado --}}
            @php
                $canSeeWarehouse = $user->hasPermission('warehouse.view')
                    && \App\Models\UnitSetting::query()
                        ->when(!$user->isVitallisAdmin(), fn($q) => $q->where('unit_id',session('active_unit_id')))
                        ->where('has_warehouse', true)
                        ->exists();
            @endphp

            @if($canSeeWarehouse)
                <details class="group space-y-1">

                    <summary
                        class="flex cursor-pointer list-none items-center justify-between rounded-lg px-4 py-3 text-sm text-emerald-50 transition hover:bg-emerald-700">
                        <span>Almoxarifado</span>
                        <span aria-hidden="true" class="vt-menu-chevron"></span>
                    </summary>

                    <div class="space-y-1 pl-4">

                        <a href="{{ route('warehouse.index') }}"
                           class="block rounded-lg px-4 py-2 text-sm text-emerald-100 hover:bg-emerald-700">
                            Estoque
                        </a>

                        @if($user->hasPermission('warehouse.inventory.manage'))
                        <a href="{{ route('warehouse.inventories.index', ['unit' => session('active_unit_id') ?: request('unit_id', 1)]) }}"
                           class="block rounded-lg px-4 py-2 text-sm text-emerald-100 hover:bg-emerald-700">
                            Inventário
                        </a>
                        @endif

                        <span class="block cursor-not-allowed rounded-lg px-4 py-2 text-sm text-emerald-300/60"
                              title="Funcionalidade em desenvolvimento">
                            Movimentações
                        </span>

                        <span class="block cursor-not-allowed rounded-lg px-4 py-2 text-sm text-emerald-300/60"
                              title="Funcionalidade em desenvolvimento">
                            Relatórios
                        </span>

                    </div>
                </details>
            @endif

            {{-- Patrimônio --}}
            @php
                $canSeeAssets = $user->hasPermission('assets.view');
            @endphp

            @if($canSeeAssets)
                <details class="group space-y-1">

                    <summary
                        class="flex cursor-pointer list-none items-center justify-between rounded-lg px-4 py-3 text-sm text-emerald-50 transition hover:bg-emerald-700">
                        <span>Patrimônio</span>
                        <span aria-hidden="true" class="vt-menu-chevron"></span>
                    </summary>

                    <div class="space-y-1 pl-4">

                        @foreach([
                            'Bens Patrimoniais',
                            'Inventário Patrimonial',
                            'Movimentações',
                            'Relatórios'
                        ] as $label)
                            <span class="block cursor-not-allowed rounded-lg px-4 py-2 text-sm text-emerald-300/60"
                                  title="Funcionalidade em desenvolvimento">
                                {{ $label }}
                            </span>
                        @endforeach

                    </div>
                </details>
            @endif

            @if($canSeeRoles)
                <a href="{{ route('roles.index') }}"
                   class="flex items-center rounded-lg px-4 py-3 text-sm transition
                   {{ request()->routeIs('roles.*')
                        ? 'bg-emerald-700 font-medium'
                        : 'text-emerald-50 hover:bg-emerald-700' }}">
                    Funções e Permissões
                </a>
            @endif

            @if($user->isVitallisAdmin())
                <a href="{{ route('networks.index') }}"
                   class="flex items-center rounded-lg px-4 py-3 text-sm transition
                   {{ request()->routeIs('networks.*')
                        ? 'bg-emerald-700 font-medium'
                        : 'text-emerald-50 hover:bg-emerald-700' }}">
                    Redes
                </a>
            @endif

        @endif


{{-- Vitallis: acesso à lista de atendimento --}}
@if(auth()->user()?->hasPermission('appointments.view') && \Illuminate\Support\Facades\Route::has('attendance.index'))
    <a data-va-menu="atendimento" href="{{ route('attendance.index') }}"
       @if(request()->routeIs('attendance.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-4 py-3 text-sm transition {{ request()->routeIs('attendance.*') ? 'bg-emerald-700 font-medium text-white' : 'text-emerald-50 hover:bg-emerald-700' }}">
        Lista de atendimento
    </a>

<script>
(() => {
    const link = document.currentScript.previousElementSibling;
    if (!link?.matches('[data-va-menu]')) return;
    const area = link.closest('nav,aside') || document;
    const place = () => {
        const agenda = [...area.querySelectorAll('a')].find(a =>
            a.pathname?.replace(/\/$/,'').endsWith('/agenda') ||
            a.textContent.trim().toLowerCase()==='agenda');
        if (!agenda) return;
        if (agenda.parentElement.tagName==='LI') {
            const item=document.createElement('li');
            item.append(link);
            agenda.parentElement.after(item);
        } else agenda.after(link);
    };
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',place,{once:true});
    else place();
})();
</script>
@endif
</nav>

    <div data-help-footer class="border-t border-emerald-700 p-4">
    @if(\Illuminate\Support\Facades\Route::has('help-center.index'))
        <a data-help-fixed href="{{ route('help-center.index') }}"
           @if(request()->routeIs('help-center.*')) aria-current="page" @endif
           class="mb-3 flex items-center gap-3 rounded-lg px-4 py-3 text-sm transition {{ request()->routeIs('help-center.*') ? 'bg-emerald-700 font-medium text-white' : 'text-emerald-50 hover:bg-emerald-700' }}">
            <span aria-hidden="true" style="display:inline-grid;place-items:center;width:18px;height:18px;flex:none;border:1.5px solid currentColor;border-radius:50%;font-weight:600;font-size:12px">?</span>
            Central de Ajuda
        </a>
    @endif
        <div class="mb-3 px-3 border-t border-emerald-700 pt-3">
            <p class="truncate text-sm font-medium text-white">
                {{ $user->name }}
            </p>

            <p class="truncate text-xs text-emerald-200">
                {{ $user->email }}
            </p>
        </div>


    </div>

</aside>
