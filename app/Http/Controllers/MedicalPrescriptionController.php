<?php

namespace App\Http\Controllers;

use App\Models\MedicalEncounter;
use App\Models\MedicalPrescription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MedicalPrescriptionController extends Controller
{
    public function store(
        Request $request,
        MedicalEncounter $encounter
    ): RedirectResponse {
        $user = $request->user();

        if (! $user->hasPermission('prescriptions.create')) {
            abort(403, 'Sem permissão para registrar prescrições.');
        }

        $networkId = (int) $request->session()->get('active_network_id');
        $unitId = (int) $request->session()->get('active_unit_id');

        if (! $networkId || ! $unitId) {
            abort(403, 'Selecione uma unidade ativa.');
        }

        $hasContext = DB::table('user_contexts')
            ->where('user_id', $user->id)
            ->where('network_id', $networkId)
            ->where('unit_id', $unitId)
            ->exists();

        if (! $hasContext) {
            abort(403, 'Contexto de unidade não autorizado.');
        }

        if (
            (int) $encounter->network_id !== $networkId ||
            (int) $encounter->unit_id !== $unitId
        ) {
            abort(403, 'Atendimento pertencente a outra unidade.');
        }

        if ((int) $encounter->professional_user_id !== (int) $user->id) {
            abort(403, 'Somente o profissional responsável pode prescrever.');
        }

        $data = $request->validate([
            'general_instructions' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.pharmacy_medication_id' => ['nullable','integer','min:1'],
            'items.*.authorized_quantity' => ['nullable','numeric','gt:0','decimal:0,3','max:999999999'],
            'items.*.medication_name' => ['required', 'string', 'max:255'],
            'items.*.presentation' => ['nullable', 'string', 'max:255'],
            'items.*.dose' => ['required', 'string', 'max:255'],
            'items.*.route' => ['required', 'string', 'max:50'],
            'items.*.frequency' => ['required', 'string', 'max:255'],
            'items.*.duration' => ['nullable', 'string', 'max:255'],
            'items.*.instructions' => ['nullable', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($encounter, $user, $data, $networkId, $unitId) {
            if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_operational_lock')) \App\Services\PharmacyOperations::mutex();
            $lockedEncounter = MedicalEncounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEncounter->status !== 'in_progress') {
                abort(422, 'O atendimento precisa estar em andamento.');
            }

            $prescription = MedicalPrescription::create([
                'medical_encounter_id' => $lockedEncounter->id,
                'patient_id' => $lockedEncounter->patient_id,
                'network_id' => $networkId,
                'unit_id' => $unitId,
                'professional_user_id' => $user->id,
                'status' => 'registered',
                'general_instructions' => $data['general_instructions'] ?? null,
                'prescribed_at' => now(),
            ]);

            $items=array_map(function($item)use($user,$networkId,$unitId){
                if(!empty($item['pharmacy_medication_id'])){
                    $work=\App\Services\WorkContext::current($user);
                    abort_unless($work&&(int)$work->network_id===$networkId&&(int)$work->unit_id===$unitId,403);
                }
                return \App\Services\PharmacyOperations::normalizePrescription($item,$networkId,$unitId);
            },$data['items']);
            $prescription->items()->createMany($items);
        });

        return redirect()->route('patients.show', [
            'patient' => $encounter->patient_id,
            'tab' => 'prescriptions',
        ])->with('success', 'Prescrição registrada com sucesso.');
    }
}