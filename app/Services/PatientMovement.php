<?php
namespace App\Services;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;
final class PatientMovement {
 public static function enter(Appointment $a, int $actor, string $stage, $at, ?int $location): void {
  $loc=$location ? DB::table('service_locations')->where('id',$location)->where('unit_id',$a->unit_id)->first() : null;
  self::close($a,$actor,$at);
  DB::table('patient_movements')->insert(['appointment_id'=>$a->id,'patient_id'=>$a->patient_id,'network_id'=>$a->network_id,'unit_id'=>$a->unit_id,'stage'=>$stage,'service_location_id'=>$loc?->id,'location_name'=>$loc?->name,'entered_by'=>$actor,'entered_at'=>$at]);
 }
 public static function close(Appointment $a,int $actor,$at): void {
  DB::table('patient_movements')->where('appointment_id',$a->id)->where('patient_id',$a->patient_id)->where('unit_id',$a->unit_id)->where('network_id',$a->network_id)->whereNull('exited_at')->update(['exited_at'=>$at,'exited_by'=>$actor]);
 }
}
