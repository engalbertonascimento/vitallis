<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\UnitSetting;
use App\Models\WarehouseInventory;
use App\Models\WarehouseStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WarehouseInventoryController extends Controller
{
    private function authorizeUnit(Request $request, Unit $unit): void
    {
        $user = $request->user();

        abort_unless(
            $user->hasPermission('warehouse.inventory.manage'),
            403
        );

        if (! $user->isVitallisAdmin()) {
            $authorized = DB::table('role_user')
                ->join('roles', 'roles.id', '=', 'role_user.role_id')
                ->where('role_user.user_id', $user->id)
                ->where('role_user.active', true)
                ->where('roles.active', true)
                ->whereNull('roles.deleted_at')
                ->where(function ($query) use ($unit) {
                    $query->where(function ($query) use ($unit) {
                        $query->where('roles.slug', 'network-admin')
                            ->where('role_user.network_id', $unit->network_id);
                    })->orWhere(function ($query) use ($unit) {
                        $query->where('roles.slug', 'unit-manager')
                            ->where('role_user.unit_id', $unit->id);
                    });
                })
                ->exists();

            abort_unless($authorized, 403);
        }

        abort_unless(
            UnitSetting::where('unit_id', $unit->id)
                ->where('has_warehouse', true)
                ->exists(),
            403
        );
    }

    public function index(Request $request, Unit $unit): View
    {
        $this->authorizeUnit($request, $unit);

        $inventories = WarehouseInventory::query()
            ->with(['createdBy', 'completedBy'])
            ->where('unit_id', $unit->id)
            ->latest()
            ->paginate(15);

        return view('warehouse.inventories.index', compact(
            'unit',
            'inventories'
        ));
    }

    public function store(Request $request, Unit $unit): RedirectResponse
    {
        $this->authorizeUnit($request, $unit);

        $inventory = DB::transaction(function () use ($request, $unit) {
            $inventory = WarehouseInventory::create([
                'unit_id' => $unit->id,
                'created_by_user_id' => $request->user()->id,
                'status' => 'open',
                'started_at' => now(),
            ]);

            $stocks = WarehouseStock::query()
                ->where('unit_id', $unit->id)
                ->get();

            foreach ($stocks as $stock) {
                $inventory->items()->create([
                    'warehouse_item_id' => $stock->warehouse_item_id,
                    'system_quantity' => $stock->quantity,
                ]);
            }

            return $inventory;
        });

        return redirect()->route('warehouse.inventories.index', $unit)
            ->with('success', 'Inventário #' . $inventory->id . ' aberto.');
    }

    public function show(
        Request $request,
        Unit $unit,
        WarehouseInventory $inventory
    ): View {
        $this->authorizeUnit($request, $unit);

        abort_unless(
            (int) $inventory->unit_id === (int) $unit->id,
            403
        );

        $inventory->load(['items.item']);

        return view('warehouse.inventories.show', compact(
            'unit',
            'inventory'
        ));
    }

    public function saveCount(
        Request $request,
        Unit $unit,
        WarehouseInventory $inventory
    ): RedirectResponse {
        $this->authorizeUnit($request, $unit);

        abort_unless(
            (int) $inventory->unit_id === (int) $unit->id,
            403
        );

        abort_unless(
            $inventory->status === 'open',
            422,
            'Inventário não está aberto.'
        );

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.counted_quantity' => ['required', 'numeric', 'min:0'],
            'items.*.reason' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($inventory, $data) {
            foreach ($data['items'] as $itemId => $values) {
                $item = $inventory->items()
                    ->whereKey($itemId)
                    ->firstOrFail();

                $counted = round((float) $values['counted_quantity'], 3);
                $system = (float) $item->system_quantity;

                $item->update([
                    'counted_quantity' => $counted,
                    'difference' => round($counted - $system, 3),
                    'reason' => $values['reason'] ?? null,
                ]);
            }
        });

        return back()->with('success', 'Conferência salva.');
    }


    public function submit(
        Request $request,
        Unit $unit,
        WarehouseInventory $inventory
    ): RedirectResponse {
        $this->authorizeUnit($request, $unit);

        abort_unless(
            $request->user()->hasPermission('warehouse.inventory.submit'),
            403
        );

        abort_unless((int) $inventory->unit_id === (int) $unit->id, 403);

        DB::transaction(function () use ($inventory) {
            $inventory = WarehouseInventory::query()
                ->lockForUpdate()
                ->findOrFail($inventory->id);

            abort_unless($inventory->status === 'open', 422);

            $items = $inventory->items()->get();

            abort_if($items->isEmpty(), 422, 'Inventário sem materiais.');

            foreach ($items as $item) {
                abort_if(
                    $item->counted_quantity === null,
                    422,
                    'Existem materiais pendentes de conferência.'
                );

                $difference = round(
                    (float) $item->counted_quantity -
                    (float) $item->system_quantity,
                    3
                );

                abort_if(
                    abs($difference) > 0.0001 && !trim((string) $item->reason),
                    422,
                    'Existem divergências sem justificativa.'
                );
            }

            $inventory->update([
                'status' => 'pending_approval',
            ]);
        });

        return back()->with(
            'success',
            'Conferência concluída e encaminhada para aprovação.'
        );
    }

    public function approve(
        Request $request,
        Unit $unit,
        WarehouseInventory $inventory
    ): RedirectResponse {
        $this->authorizeUnit($request, $unit);

        abort_unless(
            $request->user()->hasPermission('warehouse.inventory.approve'),
            403
        );

        abort_unless((int) $inventory->unit_id === (int) $unit->id, 403);

        DB::transaction(function () use ($request, $inventory) {
            $inventory = WarehouseInventory::query()
                ->lockForUpdate()
                ->findOrFail($inventory->id);

            abort_unless(
                $inventory->status === 'pending_approval',
                422,
                'Inventário não está aguardando aprovação.'
            );

            abort_if(
                (int) $inventory->created_by_user_id ===
                (int) $request->user()->id,
                403,
                'O responsável pela abertura não pode aprovar o próprio inventário.'
            );

            $inventory->update([
                'status' => 'approved',
                'completed_by_user_id' => $request->user()->id,
                'completed_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Inventário aprovado com sucesso. Nenhum saldo foi alterado.'
        );
    }

}
