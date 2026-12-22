<?php

namespace App\Http\Controllers;

use App\Models\MedicalExamRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MedicalExamPrintController extends Controller
{
    public function show(
        Request $request,
        MedicalExamRequest $examRequest
    ): View {
        $user = $request->user();

        abort_unless($user->hasPermission('exams.view'), 403);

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
            (int) $examRequest->network_id === $networkId
            && (int) $examRequest->unit_id === $unitId,
            403
        );

        $examRequest->load([
            'items',
            'professional',
            'unit',
            'medicalEncounter.patient',
        ]);

        return view('exams.print', compact('examRequest'));
    }
}
