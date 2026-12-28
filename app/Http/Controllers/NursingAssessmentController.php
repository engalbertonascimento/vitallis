<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\ClinicTriage;

class NursingAssessmentController extends Controller
{
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasPermission('medical_records.create')) {
            abort(403, 'Sem permissão para registrar acolhimento.');
        }

        $work = \App\Services\PatientConditions::scope($patient, $user);
        abort_unless($work && $patient->active, 403, 'Confira o paciente e a unidade ativa.');
        $networkId = $work->network_id;
        $unitId = $work->unit_id;

        $data = $request->validate([
            'appointment_id' => ['nullable', 'integer', 'min:1'],
            'chief_complaint' => ['required', 'string', 'max:10000'],
            'symptom_duration' => ['nullable', 'string', 'max:255'],
            'medical_history' => ['nullable', 'string', 'max:30000'],
            'allergies' => ['nullable', 'string', 'max:30000'],
            'current_medications' => ['nullable', 'string', 'max:30000'],
            'lifestyle' => ['nullable', 'string', 'max:30000'],
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'heart_rate' => ['nullable', 'integer', 'between:0,65535'],
            'respiratory_rate' => ['nullable', 'integer', 'between:0,65535'],
            'temperature' => ['nullable', 'numeric', 'between:0,99.9'],
            'oxygen_saturation' => ['nullable', 'integer', 'between:0,100'],
            'weight' => ['nullable', 'numeric', 'between:0,9999.99'],
            'height' => ['nullable', 'numeric', 'between:0,999.99'],
            'blood_glucose' => ['nullable', 'integer', 'between:0,65535'],
            'pain_scale' => ['nullable', 'integer', 'between:0,10'],
            'nursing_notes' => ['nullable', 'string', 'max:30000'],
            'referral' => ['nullable', 'string', 'max:10000'],
        ], [
            'chief_complaint.required' => 'Informe a queixa principal na avaliação inicial.',
            'appointment_id.integer' => 'Selecione uma consulta válida.',
        ]);

        ClinicTriage::record(array_merge($data, [
            'patient_id' => $patient->id,
            'network_id' => $networkId,
            'unit_id' => $unitId,
            'professional_user_id' => $user->id,
        ]));

        return redirect()
            ->route('patients.show', [
                'patient' => $patient->id,
                'tab' => 'nursing',
            ])
            ->with('success', !empty($data['appointment_id'])
                ? 'Acolhimento vinculado. O paciente continua na fila até o início da consulta.'
                : 'Acolhimento avulso registrado sem vínculo com a fila.');
    }
}
