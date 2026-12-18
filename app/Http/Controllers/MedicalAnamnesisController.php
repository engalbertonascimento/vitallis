<?php

namespace App\Http\Controllers;

use App\Models\MedicalEncounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalAnamnesisController extends Controller
{
    public function update(
        Request $request,
        MedicalEncounter $encounter
    ): RedirectResponse {
        $user = $request->user();

        $networkId = $request->session()->get('active_network_id');
        $unitId = $request->session()->get('active_unit_id');

        if (! $networkId || ! $unitId) {
            abort(403, 'Selecione uma unidade ativa.');
        }

        if (
            (int) $encounter->network_id !== (int) $networkId ||
            (int) $encounter->unit_id !== (int) $unitId
        ) {
            abort(403, 'Este atendimento pertence a outra unidade.');
        }

        $isResponsibleProfessional =
            (int) $encounter->professional_user_id === (int) $user->id;

        $canSupervise = $user->hasPermission(
            'medical_records.supervise'
        );

        if (
            ! $isResponsibleProfessional &&
            ! $canSupervise
        ) {
            abort(403, 'Você não possui autorização para editar esta anamnese.');
        }

        $data = $request->validate([
            'chief_complaint' => ['nullable', 'string', 'max:10000'],
            'history' => ['nullable', 'string', 'max:30000'],
            'physical_exam' => ['nullable', 'string', 'max:30000'],
            'assessment' => ['nullable', 'string', 'max:30000'],
            'plan' => ['nullable', 'string', 'max:30000'],
        ]);

        DB::transaction(function () use ($encounter, $data, $user) {
            $lockedEncounter = MedicalEncounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEncounter->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'encounter' => 'Somente atendimentos em andamento podem receber alterações clínicas.',
                ]);
            }

            $lockedEncounter->update(array_merge($data, [
                'updated_by_user_id' => $user->id,
            ]));
        });

        return back()->with(
            'success',
            'Anamnese salva com sucesso.'
        );
    }
}
