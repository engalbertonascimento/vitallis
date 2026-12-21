<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\UnitSetting;
use App\Models\WarehouseItem;
use App\Models\WarehouseMovement;
use App\Models\WarehouseStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    /**
     * Retorna as unidades que o usuário pode administrar.
     */
    private function allowedUnitIds(Request $request): array
    {
        $user = $request->user();

        if ($user->isVitallisAdmin()) {
            return Unit::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $networkIds = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $user->id)
            ->where('role_user.active', true)
            ->where('roles.active', true)
            ->whereNull('roles.deleted_at')
            ->where('roles.slug', 'network-admin')
            ->pluck('role_user.network_id');

        $unitIds = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $user->id)
            ->where('role_user.active', true)
            ->where('roles.active', true)
            ->whereNull('roles.deleted_at')
            ->where('roles.slug', 'unit-manager')
            ->pluck('role_user.unit_id');

        return Unit::query()
            ->where(function ($query) use ($networkIds, $unitIds) {
                $query->whereIn('network_id', $networkIds)
                    ->orWhereIn('id', $unitIds);
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Valida o acesso ao almoxarifado da unidade.
     */
    private function authorizeWarehouse(Request $request, Unit $unit): void
    {
        abort_unless(
            in_array((int) $unit->id, $this->allowedUnitIds($request), true),
            403,
            'Você não administra esta unidade.'
        );

        abort_unless(
            UnitSetting::query()
                ->where('unit_id', $unit->id)
                ->where('has_warehouse', true)
                ->exists(),
            403,
            'O almoxarifado não está habilitado nesta unidade.'
        );
    }

    /**
     * Consulta estoque e materiais.
     */
    public function index(Request $request): View
    {
        $allowedIds = $this->allowedUnitIds($request);

        $units = Unit::query()
            ->whereIn('id', $allowedIds)
            ->whereHas('settings', fn ($query) => $query->where('has_warehouse', true))
            ->orderBy('name')
            ->get();

        $unitId = $request->integer('unit_id') ?: null;

        $unit = $unitId
            ? $units->firstWhere('id', $unitId)
            : null;

        if ($unitId && ! $unit) {
            abort(403, 'Unidade fora do seu escopo.');
        }

        if ($unit) {
            $this->authorizeWarehouse($request, $unit);
        }

        $items = WarehouseItem::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $stocks = $unit
            ? WarehouseStock::query()
                ->with('item')
                ->where('unit_id', $unit->id)
                ->get()
                ->keyBy('warehouse_item_id')
            : collect();

        $movements = $unit
            ? WarehouseMovement::query()
                ->with(['item', 'user'])
                ->where('unit_id', $unit->id)
                ->latest()
                ->limit(50)
                ->get()
            : collect();

        $locations = $unit
            ? \App\Models\ServiceLocation::query()
                ->where('unit_id', $unit->id)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $locationUsers = $unit
            ? DB::table('service_location_user')
                ->join('service_locations', 'service_locations.id', '=', 'service_location_user.service_location_id')
                ->join('users', 'users.id', '=', 'service_location_user.user_id')
                ->join('role_user', 'role_user.user_id', '=', 'users.id')
                ->where('service_locations.unit_id', $unit->id)
                ->where('service_locations.active', true)
                ->where('service_location_user.active', true)
                ->where('users.active', true)
                ->where('role_user.unit_id', $unit->id)
                ->where('role_user.active', true)
                ->select([
                    'service_location_user.service_location_id',
                    'users.id',
                    'users.name',
                ])
                ->distinct()
                ->get()
            : collect();

        return view('warehouse.index', compact(
            'units',
            'unit',
            'items',
            'stocks',
            'movements',
            'locations',
            'locationUsers'
        ));
    }

    /**
     * Cadastro global de materiais.
     */
    public function storeItem(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->isVitallisAdmin()
            && $request->user()->hasPermission('warehouse.items.manage'),
            403,
            'Sem permissão para gerenciar o catálogo global.'
        );

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:warehouse_items,code'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit_of_measure' => ['required', 'string', 'max:30'],
            'minimum_stock' => ['required', 'numeric', 'min:0'],
        ]);

        WarehouseItem::create(array_merge($data, ['active' => true]));

        return back()->with('success', 'Material cadastrado.');
    }

    /**
     * Entrada ou saída de estoque.
     */
    private function move(
        Request $request,
        string $type
    ): RedirectResponse {
        $requiredPermission = $type === 'entry'
            ? 'warehouse.entries.create'
            : 'warehouse.exits.create';

        abort_unless(
            $request->user()->hasPermission($requiredPermission),
            403,
            'Sem permissão para movimentar estoque.'
        );

        $data = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'warehouse_item_id' => ['required', 'integer', 'exists:warehouse_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'expiration_date' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:5000'],
            'destination_type' => ['nullable', 'string', 'max:30'],
            'destination_name' => ['nullable', 'string', 'max:255'],
            'received_by' => ['nullable', 'string', 'max:255'],
            'purpose' => [
                $type === 'exit' ? 'required' : 'nullable',
                'string',
                'max:255',
            ],
        ]);

        if ($type === 'exit') {
            $data += $request->validate([
                'destination_service_location_id' => ['required', 'integer', 'exists:service_locations,id'],
                'received_by_user_id' => ['required', 'integer', 'exists:users,id'],
            ]);
        }

        $unit = Unit::findOrFail($data['unit_id']);
        $this->authorizeWarehouse($request, $unit);

        if ($type === 'exit') {
            $locationValid = \App\Models\ServiceLocation::query()
                ->whereKey($data['destination_service_location_id'])
                ->where('unit_id', $unit->id)
                ->where('active', true)
                ->exists();

            $receiverValid = DB::table('service_location_user')
                ->join('users', 'users.id', '=', 'service_location_user.user_id')
                ->join('role_user', 'role_user.user_id', '=', 'users.id')
                ->where('service_location_user.service_location_id', $data['destination_service_location_id'])
                ->where('service_location_user.user_id', $data['received_by_user_id'])
                ->where('service_location_user.active', true)
                ->where('users.active', true)
                ->where('role_user.unit_id', $unit->id)
                ->where('role_user.active', true)
                ->exists();

            abort_unless($locationValid && $receiverValid, 403, 'Destino ou recebedor não autorizado.');
        }



        $item = WarehouseItem::query()
            ->whereKey($data['warehouse_item_id'])
            ->where('active', true)
            ->firstOrFail();

        if ($type === 'exit') {
            $location = \App\Models\ServiceLocation::findOrFail(
                $data['destination_service_location_id']
            );

            $receiver = \App\Models\User::findOrFail(
                $data['received_by_user_id']
            );

            $data['destination_type'] = 'internal_sector';
            $data['destination_name'] = $location->name;
            $data['received_by'] = $receiver->name;
        }

        DB::transaction(function () use ($request, $unit, $item, $data, $type) {
            $stock = WarehouseStock::firstOrCreate(
                [
                    'unit_id' => $unit->id,
                    'warehouse_item_id' => $item->id,
                ],
                ['quantity' => 0]
            );

            $stock = WarehouseStock::query()
                ->whereKey($stock->id)
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = (float) $data['quantity'];
            $current = (float) $stock->quantity;

            if ($type === 'exit' && $current < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Estoque insuficiente para esta saída.',
                ]);
            }

            $stock->quantity = $type === 'entry'
                ? $current + $quantity
                : $current - $quantity;

            $stock->save();

            WarehouseMovement::create([
                'unit_id' => $unit->id,
                'warehouse_item_id' => $item->id,
                'user_id' => $request->user()->id,
                'movement_type' => $type,
                'quantity' => $quantity,
                'batch_number' => $data['batch_number'] ?? null,
                'expiration_date' => $data['expiration_date'] ?? null,
                'reason' => $data['reason'] ?? null,
                'destination_service_location_id' => $type === 'exit'
                    ? $data['destination_service_location_id']
                    : null,
                'received_by_user_id' => $type === 'exit'
                    ? $data['received_by_user_id']
                    : null,
                'destination_type' => $type === 'exit'
                    ? ($data['destination_type'] ?? null)
                    : null,
                'destination_name' => $type === 'exit'
                    ? ($data['destination_name'] ?? null)
                    : null,
                'received_by' => $type === 'exit'
                    ? ($data['received_by'] ?? null)
                    : null,
                'purpose' => $type === 'exit'
                    ? ($data['purpose'] ?? null)
                    : null,
            ]);
        });

        return back()->with(
            'success',
            $type === 'entry'
                ? 'Entrada registrada.'
                : 'Saída registrada.'
        );
    }

    public function storeEntry(Request $request): RedirectResponse
    {
        return $this->move($request, 'entry');
    }

    public function storeExit(Request $request): RedirectResponse
    {
        return $this->move($request, 'exit');
    }
}
