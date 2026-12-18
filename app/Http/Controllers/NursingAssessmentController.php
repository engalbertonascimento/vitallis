<?php

namespace App\Http\Controllers;

use App\Models\NursingAssessment;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NursingAssessmentController extends Controller
{
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasPermission('medical_records.create')) {
            abort(403, 'Sem permissão para registrar acolhimento.');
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

        $patientInNetwork = $patient->networks()
            ->where('networks.id', $networkId)
            ->wherePivot('active', true)
            ->exists();

        if (! $patientInNetwork) {
            abort(403, 'Paciente não vinculado à rede atual.');
        }

        $data = $request->validate([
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
        ]);

        NursingAssessment::create(array_merge($data, [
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
            ->with('success', 'Acolhimento registrado com sucesso.');
    }
}
