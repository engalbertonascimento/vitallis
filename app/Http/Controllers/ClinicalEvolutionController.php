<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEvolution;
use App\Models\MedicalEncounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClinicalEvolutionController extends Controller
{
    public function store(
        Request $request,
        MedicalEncounter $encounter
    ): RedirectResponse {
        $user = $request->user();
        $kind = $request->input('evolution_type');
        abort_unless(in_array($kind,['medical','nursing'],true)
            && \App\Services\ClinicalEvolutionWorkflow::activeType($user) === $kind,403);

        if (! $user->hasPermission('medical_records.create')) {
            abort(403, 'Sem permissão para registrar evolução clínica.');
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

        if (
            (int) $encounter->professional_user_id !== (int) $user->id
        ) {
            abort(403, 'Somente o profissional responsável pode registrar esta evolução.');
        }

        $data = $request->validate([
            'evolution_type' => [
                'required',
                Rule::in(['medical', 'nursing']),
            ],
            'subjective' => ['nullable', 'string', 'max:30000'],
            'objective' => ['nullable', 'string', 'max:30000'],
            'assessment' => ['nullable', 'string', 'max:30000'],
            'plan' => ['nullable', 'string', 'max:30000'],
        ]);

        if (
            ! collect([
                $data['subjective'] ?? null,
                $data['objective'] ?? null,
                $data['assessment'] ?? null,
                $data['plan'] ?? null,
            ])->contains(fn ($value) => filled($value))
        ) {
            throw ValidationException::withMessages([
                'subjective' => 'Informe pelo menos um campo da evolução.',
            ]);
        }

        DB::transaction(function () use ($encounter, $user, $data, $networkId, $unitId) {
            $lockedEncounter = MedicalEncounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEncounter->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'encounter' => 'O atendimento precisa estar em andamento.',
                ]);
            }

            ClinicalEvolution::create(array_merge($data, [
                'medical_encounter_id' => $lockedEncounter->id,
                'patient_id' => $lockedEncounter->patient_id,
                'network_id' => $networkId,
                'unit_id' => $unitId,
                'professional_user_id' => $user->id,
                'recorded_at' => now(),
            ]));
        });

        return redirect()->route('patients.show', [
            'patient' => $encounter->patient_id,
            'tab' => 'evolutions',
        ])->with('success', 'Evolução clínica registrada com sucesso.');
    }
}
