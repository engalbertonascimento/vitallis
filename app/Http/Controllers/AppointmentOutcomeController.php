<?php
namespace App\Http\Controllers;

use App\Models\Patient;
use App\Services\AppointmentOutcome;
use Illuminate\Http\Request;

final class AppointmentOutcomeController extends Controller
{
    public function store(Request $request,Patient $patient,string $appointment)
    {
        AppointmentOutcome::save($patient,$request->user(),(int)$appointment,$request->only([
            'action','revision','disposition','conduct','instructions','notes','follow_up','interval_value','interval_unit'
        ]));
        return redirect()->route('patients.show',['patient'=>$patient,'tab'=>'discharge','outcome'=>$appointment])
            ->with('vt_outcome_saved',$request->input('action')==='final'
                ?'Desfecho concluído. O atendimento continua aberto até a finalização na lista.'
                :'Rascunho salvo.');
    }
}
