<?php

namespace App\Http\Controllers;

use App\Models\MedicalEncounter;
use App\Models\MedicalExamRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MedicalExamRequestController extends Controller
{
    public function store(
        Request $request,
        MedicalEncounter $encounter
    ): RedirectResponse {
        $user = $request->user();

        abort_unless(
            $user->hasPermission('exams.create'),
            403,
            'Sem permissão para solicitar exames.'
        );

        $networkId = (int) $request->session()->get('active_network_id');
        $unitId = (int) $request->session()->get('active_unit_id');

        abort_unless($networkId && $unitId, 403);

        abort_unless(
            DB::table('user_contexts')
                ->where('user_id', $user->id)
                ->where('network_id', $networkId)
                ->where('unit_id', $unitId)
                ->exists(),
            403
        );

        abort_unless(
            (int) $encounter->network_id === $networkId
            && (int) $encounter->unit_id === $unitId,
            403
        );

        abort_unless(
            (int) $encounter->professional_user_id === (int) $user->id,
            403,
            'Somente o profissional responsável pode solicitar exames.'
        );

        $data = $request->validate([
            'priority' => ['required', Rule::in(['routine', 'urgent'])],
            'clinical_justification' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.exam_category' => ['required', 'string', 'max:100'],
            'items.*.exam_name' => ['required', 'string', 'max:255'],
            'items.*.instructions' => ['nullable', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use (
            $encounter,
            $user,
            $data,
            $networkId,
            $unitId
        ) {
            $lockedEncounter = MedicalEncounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedEncounter->status === 'in_progress',
                422,
                'O atendimento precisa estar em andamento.'
            );

            $examRequest = MedicalExamRequest::create([
                'medical_encounter_id' => $lockedEncounter->id,
                'patient_id' => $lockedEncounter->patient_id,
                'network_id' => $networkId,
                'unit_id' => $unitId,
                'professional_user_id' => $user->id,
                'priority' => $data['priority'],
                'status' => 'requested',
                'clinical_justification' => $data['clinical_justification'] ?? null,
                'requested_at' => now(),
            ]);

            $examRequest->items()->createMany($data['items']);
        });

        return redirect()->route('patients.show', [
            'patient' => $encounter->patient_id,
            'tab' => 'exams',
        ])->with('success', 'Solicitação de exames registrada.');
    }
}
