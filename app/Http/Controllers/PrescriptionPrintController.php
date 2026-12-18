<?php

namespace App\Http\Controllers;

use App\Models\MedicalPrescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PrescriptionPrintController extends Controller
{
    public function show(
        Request $request,
        MedicalPrescription $prescription
    ): View {
        $user = $request->user();

        abort_unless(
            $user->hasPermission('prescriptions.view'),
            403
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
            (int) $prescription->network_id === $networkId
            && (int) $prescription->unit_id === $unitId,
            403
        );

        $prescription->load([
            'items',
            'professional',
            'unit',
            'medicalEncounter.patient',
        ]);

        return view('prescriptions.print', compact('prescription'));
    }
}
