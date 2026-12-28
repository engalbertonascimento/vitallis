<?php
namespace App\Services;
use App\Models\{Appointment,Patient,User};
use Illuminate\Support\Facades\DB;
final class PatientJourney {
    public const STATUSES = ['open'=>'Em andamento','closed'=>'Finalizado'];
    public static function scopes(Patient $patient, User $actor): array {
        $current=WorkContext::current($actor);
        abort_unless($current && $current->unit_id && $actor->hasPermission('patients.view') && $actor->hasPermission('medical_records.view') && $actor->hasPermission('medical_records.encounters.view'),403);
        $networks=DB::table('patient_network')->where('patient_id',$patient->id)->where('active',true)->pluck('network_id')->map(fn($id)=>(int)$id)->all();
        abort_unless(in_array($current->network_id,$networks,true),403);
        return [$current->unit_id=>$current];
    }
    public static function data(Patient $patient, User $actor): array {
        $scopes=self::scopes($patient,$actor);
        $filters=request()->validate(['journey_network'=>'nullable|integer','journey_unit'=>'nullable|integer','journey_status'=>'nullable|in:'.implode(',',array_keys(self::STATUSES)), 'journey_from'=>'nullable|date_format:Y-m-d','journey_to'=>'nullable|date_format:Y-m-d','journey_page'=>'nullable|integer|min:1']);
        $network=(int)($filters['journey_network']??0); $unit=(int)($filters['journey_unit']??0);
        $networks=collect($scopes)->pluck('network_name','network_id');
        abort_if($network && !$networks->has($network),403);
        abort_if($unit && (!isset($scopes[$unit]) || ($network && $scopes[$unit]->network_id!==$network)),403);
        $query=DB::table('patient_movements')->where('patient_id',$patient->id)->where(function($q) use($scopes,$network,$unit){
            foreach($scopes as $scope) {
                if (($network && $scope->network_id!==$network)||($unit && $scope->unit_id!==$unit)) continue;
                $q->orWhere(fn($pair)=>$pair->where('network_id',$scope->network_id)->where('unit_id',$scope->unit_id));
            }
         });
        if (($filters['journey_status']??null)==='open') $query->whereNull('exited_at');
        if (($filters['journey_status']??null)==='closed') $query->whereNotNull('exited_at');
        if (!empty($filters['journey_from'])) $query->whereDate('entered_at','>=',$filters['journey_from']);
        if (!empty($filters['journey_to'])) $query->whereDate('entered_at','<=',$filters['journey_to']);
        $visits=$query->orderByDesc('entered_at')->orderByDesc('id')->paginate(6,['*'],'journey_page')->appends(array_merge(['tab'=>'journey'],$filters));
        return compact('scopes','networks','filters','visits');
    }
}
