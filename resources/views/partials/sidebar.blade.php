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

<aside class="hidden lg:flex lg:w-64 xl:w-72 bg-emerald-800 text-white flex-col">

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
        @if($user->hasPermission('dashboard.view'))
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

        {{-- ADMINISTRAÇÃO --}}
        @if(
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
                        ->where('has_warehouse', true)
                        ->exists();
            @endphp

            @if($canSeeWarehouse)
                <a href="{{ route('warehouse.index') }}"
                   class="flex items-center rounded-lg px-4 py-3 text-sm transition
                   {{ request()->routeIs('warehouse.*')
                        ? 'bg-emerald-700 font-medium'
                        : 'text-emerald-50 hover:bg-emerald-700' }}">
                    Almoxarifado
                </a>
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

    </nav>

    <div class="border-t border-emerald-700 p-4">
        <div class="mb-3 px-3">
            <p class="truncate text-sm font-medium text-white">
                {{ $user->name }}
            </p>

            <p class="truncate text-xs text-emerald-200">
                {{ $user->email }}
            </p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit"
                    class="w-full rounded-lg px-3 py-2 text-left text-sm text-emerald-100 transition hover:bg-emerald-700">
                Sair
            </button>
        </form>
    </div>

</aside>
