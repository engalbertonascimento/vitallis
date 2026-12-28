<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\UnitSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UnitSettingController extends Controller
{
    private function authorizeUnit(Request $request, Unit $unit): void
    {
        $user = $request->user();

        if ($user->isVitallisAdmin()) {
            return;
        }

        $authorized = DB::table('role_user')
                ->where('role_user.id', request()->attributes->get('work.current')?->link_id)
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

        abort_unless($authorized, 403, 'Você não administra esta unidade.');
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $units = Unit::query()
            ->where('active', true)
            ->when(! $user->isVitallisAdmin(), function ($query) use ($user) {
                $query->where(function ($query) use ($user) {
                    $query->whereIn('network_id', function ($subquery) use ($user) {
                        $subquery->select('role_user.network_id')
                            ->from('role_user')
                ->where('role_user.id', request()->attributes->get('work.current')?->link_id)
                            ->join('roles', 'roles.id', '=', 'role_user.role_id')
                            ->where('role_user.user_id', $user->id)
                            ->where('role_user.active', true)
                            ->where('roles.active', true)
                            ->whereNull('roles.deleted_at')
                            ->where('roles.slug', 'network-admin');
                    })->orWhereIn('id', function ($subquery) use ($user) {
                        $subquery->select('role_user.unit_id')
                            ->from('role_user')
                ->where('role_user.id', request()->attributes->get('work.current')?->link_id)
                            ->join('roles', 'roles.id', '=', 'role_user.role_id')
                            ->where('role_user.user_id', $user->id)
                            ->where('role_user.active', true)
                            ->where('roles.active', true)
                            ->whereNull('roles.deleted_at')
                            ->where('roles.slug', 'unit-manager');
                    });
                });
            })
            ->with('network')
            ->orderBy('name')
            ->get();

        abort_if(
            ! $user->isVitallisAdmin() && $units->isEmpty(),
            403,
            'Você não administra nenhuma unidade.'
        );

        return view('units.settings-index', compact('units'));
    }

    public function edit(Request $request, Unit $unit): View
    {
        $this->authorizeUnit($request, $unit);

        $settings = UnitSetting::firstOrNew([
            'unit_id' => $unit->id,
        ]);

        return view('units.settings', compact('unit', 'settings'));
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $this->authorizeUnit($request, $unit);

        $booleanFields = [
            'operates_24h',
            'operates_on_holidays',
            'accepts_walk_ins',
            'accepts_appointments',
            'has_pharmacy',
            'has_warehouse',
            'has_laboratory',
            'has_vaccination_room',
            'has_procedure_room',
            'has_dressing_room',
            'has_observation_room',
            'has_beds',
            'has_consulting_rooms',
            'has_reception',
            'has_nursing_room',
            'has_inventory_control',
            'has_medication_dispensing',
            'has_material_control',
            'has_equipment_management',
            'requires_nursing_triage',
            'requires_nursing_before_medical',
            'requires_clinical_record_before_completion',
        ];

        $rules = [];

        foreach ($booleanFields as $field) {
            $rules[$field] = ['required', 'boolean'];
        }

        $rules['hours'] = ['required','array:0,1,2,3,4,5,6','size:7'];
        $rules['hours.*.is_open'] = ['required', 'boolean'];
        $rules['hours.*.opens_at'] = ['nullable', 'date_format:H:i'];
        $rules['hours.*.closes_at'] = ['nullable', 'date_format:H:i'];

        $data = $request->validate($rules);
        foreach ($data['hours'] as $day=>$period) {
            if (!$period['is_open'] || $data['operates_24h']) continue;
            if (empty($period['opens_at']) || empty($period['closes_at']) || $period['opens_at'] >= $period['closes_at']) {
                $label=['domingo','segunda-feira','terça-feira','quarta-feira','quinta-feira','sexta-feira','sábado'][$day];
                \App\Services\ClinicAgenda::fail("hours.$day.opens_at","Confira o expediente de $label. A abertura deve ser anterior ao fechamento.");
            }
        }
        if ($data['has_medication_dispensing'] && !$data['has_pharmacy'])
            \App\Services\ClinicAgenda::fail('has_medication_dispensing','Para desativar a farmácia, desative também a dispensação de medicamentos.');

        DB::transaction(function () use ($unit, $request, $data, $booleanFields) {
            $settingsData = [];

            foreach ($booleanFields as $field) {
                $settingsData[$field] = (bool) $data[$field];
            }

            $settingsData['updated_by_user_id'] = $request->user()->id;

            \App\Models\UnitSetting::updateOrCreate(
                ['unit_id' => $unit->id],
                $settingsData
            );

            foreach ($data['hours'] as $weekday => $hours) {
                \App\Models\UnitOperatingHour::updateOrCreate(
                    [
                        'unit_id' => $unit->id,
                        'weekday' => (int) $weekday,
                    ],
                    [
                        'is_open' => (bool) $hours['is_open'],
                        'opens_at' => $hours['is_open'] ? ($hours['opens_at'] ?? null) : null,
                        'closes_at' => $hours['is_open'] ? ($hours['closes_at'] ?? null) : null,
                    ]
                );
            }
        });

        return back()->with('success', 'Configurações operacionais atualizadas.');
    }

}
