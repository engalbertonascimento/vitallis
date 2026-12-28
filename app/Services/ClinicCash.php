<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Appointment;

final class ClinicCash
{
    public const METHODS=['cash'=>'Dinheiro','pix'=>'Pix','credit'=>'Crédito','debit'=>'Débito','insurance'=>'Convênio recebido'];
    public static function cents(string $value): int
    {
        if(!preg_match('/^[0-9]{1,7}([.,][0-9]{1,2})?$/D',$value))ClinicAgenda::fail('amount','Informe um valor sem separador de milhar, como 120,50.');
        $parts=explode('.',str_replace(',','.',$value));
        $amount=(int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
        if(!$amount)ClinicAgenda::fail('amount','O valor precisa ser positivo.');
        return $amount;
    }

    public static function post(object $work,$user,array $data): void
    {
        $action=$data['action'];
        abort_unless(in_array($action,['receive','reverse','close'],true) && $user->active
            && (int)$work->user_id===(int)$user->id && $user->hasPermission('clinic_cash.view')
            && $user->hasPermission('clinic_cash.'.$action),403);
        DB::transaction(function()use($work,$user,$action,$data){
            $unit=$work->unit_id;
            abort_unless(DB::table('units')->where('id',$unit)->where('network_id',$work->network_id)
                ->where('active',true)->whereNull('deleted_at')->lockForUpdate()->first(),403);
            $day=today()->toDateString();
            if($data['day']!==$day || (int)$data['unit_id']!==$unit)
                ClinicAgenda::fail('day','A data ou a unidade mudou. Reabra o caixa.');
            $all=DB::table('clinic_cash_entries')->where('unit_id',$unit);
            $today=(clone $all)->where('business_day',$day);
            if((clone $today)->where('kind','close')->exists())ClinicAgenda::fail('day','O caixa de hoje já foi fechado.');
            if(DB::table('clinic_cash_entries')->where('token',$data['token'])->exists())
                ClinicAgenda::fail('token','Operação já processada. Confira os lançamentos.');
            $row=['unit_id'=>$unit,'author_id'=>$user->id,'business_day'=>$day,'kind'=>$action,'token'=>$data['token'],
                'created_at'=>now(),'updated_at'=>now()];
            if($action==='receive'){
                $a=Appointment::query()->whereKey($data['appointment_id'])->where('unit_id',$unit)
                    ->where('network_id',$work->network_id)->whereIn('status',['waiting','in_progress','completed'])
                    ->whereHas('patient.networks',fn($q)=>$q->where('networks.id',$work->network_id)->where('patient_network.active',1))
                    ->lockForUpdate()->first();
                if(!$a)ClinicAgenda::fail('appointment_id','Atendimento indisponível para recebimento.');
                if((clone $all)->where('appointment_id',$a->id)->sum('cents')>0)
                    ClinicAgenda::fail('appointment_id','Já existe recebimento para esta consulta. Confira o extrato.');
                $row+=['appointment_id'=>$a->id,'method'=>$data['method'],'cents'=>self::cents($data['amount'])];
            }elseif($action==='reverse'){
                $original=(clone $all)->where('kind','receive')->where('id',$data['entry'])->first();
                if(!$original || (clone $all)->where('reversal_of',$original->id)->exists())
                    ClinicAgenda::fail('entry','Lançamento indisponível ou já estornado.');
                $row+=['appointment_id'=>$original->appointment_id,'method'=>$original->method,'cents'=>-$original->cents,
                    'reason'=>$data['reason'],'reversal_of'=>$original->id];
            }else{
                if((int)$data['last']!==(int)$today->max('id'))ClinicAgenda::fail('last','Há novos lançamentos. Confira os totais novamente.');
                $row['cents']=0;
            }
            DB::table('clinic_cash_entries')->insert($row);
        },3);
    }
}
