<?php

namespace App\Http\Controllers;

use App\Models\Network;
use App\Models\ServiceLocation;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\WorkContext;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceLocationController extends Controller
{
    /**
     * Tipos de locais suportados pelo Vitallis.
     */
    private const LOCATION_TYPES = [
        'building' => 'Edifício',
        'block' => 'Bloco',
        'floor' => 'Andar',
        'wing' => 'Ala',
        'sector' => 'Setor',
        'room' => 'Sala',
        'office' => 'Consultório',
        'bed' => 'Leito',
        'other' => 'Outro',
    ];

    /**
     * Lista os locais de atendimento da unidade ativa.
     */
    public function index(Request $request): View
    {
        $global = $this->isGlobal($request);
        $unit = $this->selectedUnit($request, false);
        $networkId = $global ? $this->selectionId($request, 'network_id') : $unit->network_id;
        $networks = $global ? Network::query()->where('active', true)->orderBy('name')->get() : collect();
        $units = $global && $networkId
            ? Unit::query()->where('active', true)->where('network_id', $networkId)->orderBy('name')->get()
            : collect();
        $scope = $this->scopeParameters($request, $unit);

        $search = trim(
            (string) $request->get('search')
        );

        $type = trim(
            (string) $request->get('type')
        );

        $locations = ServiceLocation::query()
            ->with('parent')
            ->where('unit_id', $unit?->id)
            ->when(!$unit, fn ($query) => $query->whereRaw('1 = 0'))
            ->when(
                $search !== '',
                function ($query) use ($search) {
                    $query->where(
                        function ($query) use ($search) {
                            $query
                                ->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'code',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'description',
                                    'like',
                                    "%{$search}%"
                                );
                        }
                    );
                }
            )
            ->when(
                $type !== '',
                fn ($query) => $query->where(
                    'type',
                    $type
                )
            )
            ->orderBy('parent_id')
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(5)
            ->withQueryString();

        return view(
            'service-locations.index',
            [
                'unit' => $unit,
                'locations' => $locations,
                'global' => $global,
                'networkId' => $networkId,
                'networks' => $networks,
                'units' => $units,
                'scope' => $scope,
                'types' => self::LOCATION_TYPES,
                'search' => $search,
                'type' => $type,
            ]
        );
    }

    /**
     * Formulário de criação.
     */
    public function create(Request $request): View
    {
        $unit = $this->selectedUnit($request);

        /*
         * Um local só pode ter como pai outro local
         * pertencente à mesma unidade.
         */
        $parents = ServiceLocation::query()
            ->where(
                'unit_id',
                $unit->id
            )
            ->where('active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get([
                'id',
                'parent_id',
                'type',
                'name',
                'code',
            ]);

        return view(
            'service-locations.create',
            [
                'unit' => $unit,
                'parents' => $parents,
                'scope' => $this->scopeParameters($request, $unit),
                'types' => self::LOCATION_TYPES,
            ]
        );
    }

    /**
     * Cadastra um local de atendimento.
     */
    public function store(
        Request $request
    ): RedirectResponse {
        $unit = $this->selectedUnit($request);

        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                'exists:service_locations,id',
            ],

            'type' => [
                'required',
                Rule::in(
                    array_keys(
                        self::LOCATION_TYPES
                    )
                ),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'description' => [
                'nullable',
                'string',
                'max:65535',
            ],
        ]);

        $parentId = ! empty(
            $validated['parent_id']
        )
            ? (int) $validated['parent_id']
            : null;

        /*
         * Nunca aceita um parent_id de outra unidade,
         * mesmo que o HTML seja manipulado.
         */
        if ($parentId !== null) {
            $parentExists = ServiceLocation::query()
                ->whereKey($parentId)
                ->where(
                    'unit_id',
                    $unit->id
                )
                ->where('active', true)
                ->exists();

            if (! $parentExists) {
                throw ValidationException::withMessages([
                    'parent_id' =>
                        'O local superior selecionado não pertence à unidade atual.',
                ]);
            }
        }

        $code = ! empty($validated['code'])
            ? strtoupper(
                trim($validated['code'])
            )
            : null;

        /*
         * Código é único dentro da unidade.
         */
        if (
            $code !== null
            && ServiceLocation::query()
                ->where(
                    'unit_id',
                    $unit->id
                )
                ->where(
                    'code',
                    $code
                )
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'code' =>
                    'Já existe um local com este código nesta unidade.',
            ]);
        }

        ServiceLocation::create([
            'unit_id' => $unit->id,
            'parent_id' => $parentId,
            'type' => $validated['type'],
            'name' => trim(
                $validated['name']
            ),
            'code' => $code,
            'description' =>
                $validated['description'] ?? null,
            'active' => true,
        ]);

        return redirect()
            ->route('service-locations.index', $this->scopeParameters($request, $unit))
            ->with(
                'success',
                'Local de atendimento cadastrado com sucesso.'
            );
    }

    /**
     * Formulário de edição.
     */
    public function edit(
        Request $request,
        ServiceLocation $serviceLocation
    ): View {
        $unit = $this->authorizeLocationContext($request, $serviceLocation);

        /*
         * Impede selecionar o próprio registro como pai.
         */
        $parents = ServiceLocation::query()
            ->where(
                'unit_id',
                $serviceLocation->unit_id
            )
            ->where(
                'id',
                '!=',
                $serviceLocation->id
            )
            ->where('active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get([
                'id',
                'parent_id',
                'type',
                'name',
                'code',
            ]);

        return view(
            'service-locations.edit',
            [
                'serviceLocation' =>
                    $serviceLocation,

                'unit' => $unit,
                'parents' => $parents,
                'scope' => $this->scopeParameters($request, $unit),
                'types' => self::LOCATION_TYPES,
            ]
        );
    }

    /**
     * Atualiza um local.
     */
    public function update(
        Request $request,
        ServiceLocation $serviceLocation
    ): RedirectResponse {
        $unit = $this->authorizeLocationContext($request, $serviceLocation);

        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                'exists:service_locations,id',
            ],

            'type' => [
                'required',
                Rule::in(
                    array_keys(
                        self::LOCATION_TYPES
                    )
                ),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'description' => [
                'nullable',
                'string',
                'max:65535',
            ],
        ]);

        $parentId = ! empty(
            $validated['parent_id']
        )
            ? (int) $validated['parent_id']
            : null;

        if (
            $parentId !== null
            && $parentId === $serviceLocation->id
        ) {
            throw ValidationException::withMessages([
                'parent_id' =>
                    'Um local não pode ser superior de si mesmo.',
            ]);
        }

        if ($parentId !== null) {
            $parent = ServiceLocation::query()
                ->whereKey($parentId)
                ->where(
                    'unit_id',
                    $serviceLocation->unit_id
                )
                ->where('active', true)
                ->first();

            if (! $parent) {
                throw ValidationException::withMessages([
                    'parent_id' =>
                        'O local superior selecionado não pertence à mesma unidade.',
                ]);
            }

            /*
             * Protege contra ciclos simples da hierarquia.
             *
             * Exemplo proibido:
             * Bloco A -> Ala X -> Bloco A.
             */
            if (
                $this->wouldCreateCycle(
                    $serviceLocation,
                    $parent
                )
            ) {
                throw ValidationException::withMessages([
                    'parent_id' =>
                        'Esta seleção criaria um ciclo na hierarquia dos locais.',
                ]);
            }
        }

        $code = ! empty($validated['code'])
            ? strtoupper(
                trim($validated['code'])
            )
            : null;

        if (
            $code !== null
            && ServiceLocation::query()
                ->where(
                    'unit_id',
                    $serviceLocation->unit_id
                )
                ->where(
                    'code',
                    $code
                )
                ->where(
                    'id',
                    '!=',
                    $serviceLocation->id
                )
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'code' =>
                    'Já existe outro local com este código nesta unidade.',
            ]);
        }

        $serviceLocation->update([
            'parent_id' => $parentId,
            'type' => $validated['type'],
            'name' => trim(
                $validated['name']
            ),
            'code' => $code,
            'description' =>
                $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('service-locations.index', $this->scopeParameters($request, $unit))
            ->with(
                'success',
                'Local de atendimento atualizado com sucesso.'
            );
    }

    /**
     * Ativa ou desativa o local.
     */
    public function toggleStatus(
        Request $request,
        ServiceLocation $serviceLocation
    ): RedirectResponse {
        $unit = $this->authorizeLocationContext($request, $serviceLocation);

        /*
         * Não desativa um pai enquanto possuir
         * filhos ativos abaixo dele.
         */
        if (
            $serviceLocation->active
            && $serviceLocation
                ->children()
                ->where('active', true)
                ->exists()
        ) {
            return redirect()->route('service-locations.index', $this->scopeParameters($request, $unit))->withErrors([
                'location' =>
                    'Este local possui locais filhos ativos. Desative primeiro os níveis inferiores.',
            ]);
        }

        $serviceLocation->update([
            'active' =>
                ! $serviceLocation->active,
        ]);

        return redirect()
            ->route('service-locations.index', $this->scopeParameters($request, $unit))
            ->with(
                'success',
                $serviceLocation->active
                    ? 'Local ativado com sucesso.'
                    : 'Local desativado com sucesso.'
            );
    }

    /**
     * Confirma que o registro pertence
     * ao contexto ativo do usuário.
     */
    private function authorizeLocationContext(
        Request $request,
        ServiceLocation $serviceLocation
    ): Unit {
        $unit = $this->selectedUnit($request);
        abort_unless((int) $serviceLocation->unit_id === (int) $unit->id, 403,
            'Este local pertence a outra unidade.');
        return $unit;
    }

    /**
     * Verifica se trocar o pai criaria
     * um ciclo na árvore de locais.
     */
    private function wouldCreateCycle(
        ServiceLocation $location,
        ServiceLocation $candidateParent
    ): bool {
        $current = $candidateParent;

        while ($current) {
            if (
                (int) $current->id
                === (int) $location->id
            ) {
                return true;
            }

            if (! $current->parent_id) {
                break;
            }

            $current = ServiceLocation::query()
                ->whereKey(
                    $current->parent_id
                )
                ->where(
                    'unit_id',
                    $location->unit_id
                )
                ->first();
        }

        return false;
    }

    private function isGlobal(Request $request): bool
    {
        $work = WorkContext::current($request->user());
        return $work && $work->slug === 'vitallis-admin'
            && $work->network_id === 0 && $work->unit_id === 0;
    }

    private function selectionId(Request $request, string $key): ?int
    {
        // Query explícita, nunca parâmetros do formulário ou unidade persistida.
        $value = $request->query($key);
        if ($value === null || $value === '') {
            return null;
        }
        abort_unless(is_string($value) && preg_match('/^[1-9][0-9]*$/D', $value)
            && filter_var($value, FILTER_VALIDATE_INT) !== false, 403, 'Seleção inválida.');
        return (int) $value;
    }

    private function selectedUnit(Request $request, bool $required = true): ?Unit
    {
        $work = WorkContext::current($request->user());
        abort_unless($work !== null, 403, 'Selecione um contexto válido.');
        $networkId = $this->selectionId($request, 'network_id');
        $unitId = $this->selectionId($request, 'unit_id');

        if ($this->isGlobal($request)) {
            abort_if($unitId && !$networkId, 403, 'Selecione a rede da unidade.');
            if ($networkId) {
                abort_unless(Network::query()->whereKey($networkId)->where('active', true)->exists(),
                    403, 'Rede indisponível.');
            }
            if (!$unitId) {
                abort_if($required, 403, 'Selecione uma rede e uma unidade.');
                return null;
            }
        } else {
            abort_unless($work->network_id && $work->unit_id, 403, 'Selecione uma unidade de trabalho.');
            abort_if(($networkId !== null && $networkId !== $work->network_id)
                || ($unitId !== null && $unitId !== $work->unit_id), 403, 'Unidade fora do contexto ativo.');
            $networkId = $work->network_id;
            $unitId = $work->unit_id;
        }

        $unit = Unit::query()->with('network')->whereKey($unitId)
            ->where('network_id', $networkId)->where('active', true)
            ->whereHas('network', fn ($query) => $query->where('active', true))->first();
        abort_unless($unit, 403, 'Unidade indisponível nesta rede.');
        return $unit;
    }

    private function scopeParameters(Request $request, ?Unit $unit): array
    {
        return $this->isGlobal($request) && $unit
            ? ['network_id' => $unit->network_id, 'unit_id' => $unit->id] : [];
    }
}
