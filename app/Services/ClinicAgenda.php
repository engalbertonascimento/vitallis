<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ClinicAgenda
{
    public static function fail(string $field,string $message): never
    {
        throw ValidationException::withMessages([$field=>$message]);
    }

    public static function checkHours(int $unit,int $day,string $start,string $end,bool $confirmed): bool
    {
        if(DB::table('unit_settings')->where('unit_id',$unit)->value('operates_24h'))return false;
        $hours=DB::table('unit_operating_hours')->where('unit_id',$unit)->where('weekday',$day)->first();
        if(!$hours)return false;
        $outside=!$hours->is_open || !$hours->opens_at || !$hours->closes_at ||
            substr($start,0,5)<substr($hours->opens_at,0,5) || substr($end,0,5)>substr($hours->closes_at,0,5);
        if($outside && !$confirmed){
            $detail=$hours->is_open && $hours->opens_at && $hours->closes_at
                ? 'Expediente das '.substr($hours->opens_at,0,5).' às '.substr($hours->closes_at,0,5).'.'
                : 'Unidade fechada ou sem horário definido nesse dia.';
            self::fail('outside_hours',$detail.' Ajuste o horário ou confirme a exceção.');
        }
        return $outside;
    }

    public static function checkSlot(int $unit,Carbon $start,Carbon $end,bool $walk,bool $confirmed): bool
    {
        $rules=DB::table('unit_settings')->where('unit_id',$unit)->first();
        if($walk && (!$rules?->accepts_walk_ins || !$start->isToday()))
            self::fail('date','Demanda espontânea exige a data de hoje e uma unidade que aceite essa modalidade.');
        if(!$walk && $rules && !$rules->accepts_appointments)
            self::fail('date','Esta unidade está com agendamentos desativados.');
        return self::checkHours($unit,$start->dayOfWeek,$start->format('H:i'),$end->format('H:i'),$confirmed);
    }

    public static function returns(object $work)
    {
        return DB::table('appointment_outcomes as o')
            ->join('appointments as a',function($j){
                foreach(['id'=>'appointment_id','unit_id'=>'unit_id','patient_id'=>'patient_id','network_id'=>'network_id'] as $a=>$o)
                    $j->on('a.'.$a,'o.'.$o);
            })->join('patients as p','p.id','a.patient_id')->join('users as u','u.id','a.professional_user_id')
            ->where('a.network_id',$work->network_id)->where('a.unit_id',$work->unit_id)
            ->where('p.active',1)->whereNull('p.deleted_at')->whereNull('a.deleted_at')
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('patient_network as pn')->whereColumn('pn.patient_id','p.id')
                ->whereColumn('pn.network_id','a.network_id')->where('pn.active',1))
            ->where('a.status','completed')->where('o.status','final')->where('o.follow_up','interval')
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('clinic_bookings as b')
                ->join('appointments as r','r.id','b.appointment_id')->whereColumn('b.origin_id','a.id')
                ->whereColumn('r.unit_id','a.unit_id')->whereColumn('r.patient_id','a.patient_id')
                ->whereNull('r.deleted_at')->whereNotIn('r.status',['cancelled','no_show']))
            ->select(['a.id','a.patient_id','p.name','u.name as professional','a.schedule_id','a.starts_at','o.interval_unit','o.interval_value']);
    }

    public static function suggested(object $row): Carbon
    {
        $day=Carbon::parse($row->starts_at)->startOfDay();
        $n=(int)$row->interval_value;
        return match($row->interval_unit){
            'months'=>$day->addMonthsNoOverflow($n),'weeks'=>$day->addWeeks($n),default=>$day->addDays($n)
        };
    }

    public static function origin($user,object $work,int $id,bool $lock=false): object
    {
        abort_unless($user->hasPermission('appointments.returns') && $user->hasPermission('patients.view')
            && $user->hasPermission('appointments.view') && $user->hasPermission('appointments.create'),403);
        if($lock)Appointment::query()->where('unit_id',$work->unit_id)->where('network_id',$work->network_id)
            ->whereKey($id)->lockForUpdate()->firstOrFail();
        $row=self::returns($work)->where('a.id',$id)->first();
        if(!$row)self::fail('patient_id','Retorno indisponível ou já marcado. Atualize a lista de retornos.');
        return $row;
    }

    public static function drafts(Appointment $a): bool
    {
        $where=['appointment_id'=>$a->id,'unit_id'=>$a->unit_id,'network_id'=>$a->network_id,'patient_id'=>$a->patient_id];
        if(DB::table('appointment_outcomes')->where($where)->where('status','draft')->exists())return true;
        $episode=DB::table('medical_encounters')->where($where)->whereNull('deleted_at')->lockForUpdate()->value('id');
        return $episode && DB::table('clinical_evolution_drafts')->where('medical_encounter_id',$episode)->where('active_slot',1)->exists();
    }

    public static function transition(Appointment $a,array $changes): void
    {
        $count=Appointment::query()->whereKey($a->id)->where('status',$a->status)
            ->where('network_id',$a->network_id)->where('unit_id',$a->unit_id)->where('patient_id',$a->patient_id)
            ->where('starts_at',$a->getRawOriginal('starts_at'))->update($changes);
        if(!$count)self::fail('appointment','O agendamento mudou. Atualize a tela e confira os dados.');
    }
}
