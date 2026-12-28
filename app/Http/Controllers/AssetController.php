<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class AssetController extends Controller
{
    private function authorizeUnit(Request $request, Unit $unit, string $permission): void
    {
        abort_unless(
            $request->user()->hasPermission(
                $permission,
                (int) $unit->network_id,
                (int) $unit->id
            ),
            403
        );
    }

    public function index(Request $request, Unit $unit): View
    {
        $this->authorizeUnit($request, $unit, 'assets.view');

        $assets = Asset::query()
            ->where('network_id', $unit->network_id)
            ->where('unit_id', $unit->id)
            ->latest()
            ->paginate(20);

        return view('assets.index', compact('unit', 'assets'));
    }

    public function store(Request $request, Unit $unit): RedirectResponse
    {
        $this->authorizeUnit($request, $unit, 'assets.view');
        $this->authorizeUnit($request, $unit, 'assets.create');

        $data = $request->validate([
            'number_origin' => ['required', Rule::in(['existing', 'generated'])],
            'asset_number' => [
                Rule::requiredIf($request->number_origin === 'existing'),
                'nullable',
                'string',
                'max:100',
            ],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
            'condition' => ['required', Rule::in(['good', 'regular', 'damaged'])],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
            'acquired_at' => ['nullable', 'date'],
            'acquisition_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $unit, $data) {
            if ($data['number_origin'] === 'existing') {
                $number = trim($data['asset_number']);

                abort_if(
                    Asset::withTrashed()
                        ->where('network_id', $unit->network_id)
                        ->where('asset_number', $number)
                        ->exists(),
                    422,
                    'Número patrimonial já cadastrado nesta rede.'
                );
            } else {
                $number = 'TMP-' . (string) \Illuminate\Support\Str::uuid();
            }

            $asset = Asset::create([
                ...$data,
                'network_id' => $unit->network_id,
                'unit_id' => $unit->id,
                'asset_number' => $number,
                'created_by_user_id' => $request->user()->id,
            ]);

            if ($data['number_origin'] === 'generated') {
                $asset->update([
                    'asset_number' => 'PAT-' . str_pad($asset->id, 6, '0', STR_PAD_LEFT),
                ]);
            }
        });

        return back()->with('success', 'Bem patrimonial cadastrado.');
    }
}
