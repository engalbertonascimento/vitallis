<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class DynamicPrescriptionCatalog
{
    // Preserve the existing unit gating for authorization of dispensing.
    public static function options(int $network, int $unit): array
    {
        if (!$network || !$unit || !Schema::hasTable('pharmacy_warehouse_links')
            || !Schema::hasTable('pharmacy_medication_references')) return [];

        $allowed = PharmacyOperations::prescriptionOptions($network, $unit)->keyBy('id');
        if ($allowed->isEmpty()) return [];
        $ids = $allowed->keys();
        $medications = DB::table('pharmacy_medications')->where('network_id', $network)
            ->whereIntegerInRaw('id', $ids->all())->orderBy('name')->orderBy('id')->get(['id','name','presentation','code','trade_name','configuration','prescribing','safety']);
        $refs = DB::table('pharmacy_medication_references as l')
            ->join('catalog_reference_entries as r','r.id','=','l.reference_id')
            ->leftJoin('catalog_reference_entries as u', function($join) use ($network) {
                $join->on('u.id','=','l.measure_id')->where('u.network_id',$network)
                    ->where('u.kind','unidades-de-medida')->where('u.status','active');
            })
            ->whereIntegerInRaw('l.medication_id',$ids->all())->where('r.network_id',$network)
            ->where('r.status','active')->whereIn('l.slot',['route','frequency','ingredient'])
            ->where(function($q) {
                $q->where(fn($x)=>$x->where('l.slot','route')->where('r.kind','vias-de-administracao'))
                    ->orWhere(fn($x)=>$x->where('l.slot','frequency')->where('r.kind','frequencias'))
                    ->orWhere(fn($x)=>$x->where('l.slot','ingredient')->where('r.kind','principios-ativos')->whereNotNull('u.id'));
            })->orderBy('r.name')->orderBy('r.id')
            ->get(['l.medication_id','l.slot','r.name','l.amount','u.code as measure_code','u.name as measure_name'])
            ->groupBy('medication_id');
        $units = DB::table('catalog_reference_entries')->where('network_id',$network)
            ->where('kind','unidades-de-medida')->where('status','active')->get(['id','name','code'])->keyBy('id');
        $result = [];
        foreach ($medications as $m) {
            $linked = $refs->get($m->id,collect());
            $routes = $linked->where('slot','route')->pluck('name')->filter(fn($v)=>is_string($v)&&mb_strlen($v)<=50)->unique()->values()->all();
            $frequencies = $linked->where('slot','frequency')->pluck('name')->filter(fn($v)=>is_string($v)&&mb_strlen($v)<=255)->unique()->values()->all();
            // Do not expose incomplete or inactive references as prescription options.
            if (!$routes || !$frequencies) continue;
            $p = json_decode($m->prescribing??'{}',true) ?: [];
            $s = json_decode($m->safety??'{}',true) ?: [];
            $c = json_decode($m->configuration??'{}',true) ?: [];
            $u = $units->get($p['dose_measure_id']??0);
            $measure = $u ? $u->name : null;
            $option = [
                'id'=>(int)$m->id,'name'=>$m->name,'presentation'=>$m->presentation??'',
                'code'=>$m->code,'trade_name'=>$m->trade_name??'',
                'unit'=>$allowed[$m->id]->measure_code?:$allowed[$m->id]->measure_name,
                'routes'=>$routes,'frequencies'=>$frequencies,
                'unit_label'=>$allowed[$m->id]->measure_name,
                'dose_options'=>PrescriptionDoseOptions::labels($p['dose_options']??null,$measure),
                'composition'=>$linked->where('slot','ingredient')->map(fn($r)=>trim($r->name.' '.$r->amount.' '.($r->measure_name?:$r->measure_code)))->values()->all(),
                'dose_min'=>$p['dose_min']??null,'dose_max'=>$p['dose_max']??null,'dose_unit'=>$measure,
                'interval_min'=>$p['interval_min']??null,'interval_max'=>$p['interval_max']??null,
                'reference_posology'=>$p['reference_posology']??null,
                'instructions'=>$p['instructions']??null,'technical_reference'=>$p['technical_reference']??null,
                'alerts'=>$s['alerts']??null,'interactions'=>$s['interactions']??null,'contraindications'=>$s['contraindications']??null,
                'high_alert'=>(bool)($c['high_alert']??false),'controlled'=>(bool)($c['controlled']??false),
                'antimicrobial'=>(bool)($c['antimicrobial']??false),
            ];
            // Hash only the published data used in the form, never the unapproved revision.
            $option['fingerprint']=hash('sha256',json_encode($option,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            $result[(int)$m->id]=$option;
        }
        return $result;
    }

    public static function check(array $item, array $options, string $prefix): array
    {
        $id=(int)($item['pharmacy_medication_id']??0);
        $fingerprint=$item['catalog_fingerprint']??null;
        unset($item['catalog_fingerprint']);
        if (!$id) return $item;
        $option=$options[$id]??null;
        if (!$option || !$fingerprint || !hash_equals($option['fingerprint'],$fingerprint))
            throw ValidationException::withMessages([$prefix.'pharmacy_medication_id'=>'Medicamento indisponível ou cadastro alterado. Confira e selecione novamente.']);
        if (!in_array($item['route']??null,$option['routes'],true))
            throw ValidationException::withMessages([$prefix.'route'=>'Selecione uma via cadastrada para este medicamento.']);
        if (!in_array($item['frequency']??null,$option['frequencies'],true))
            throw ValidationException::withMessages([$prefix.'frequency'=>'Selecione uma frequência cadastrada para este medicamento.']);
        if (!in_array($item['dose']??null,$option['dose_options']??[],true))
            throw ValidationException::withMessages([$prefix.'dose'=>'Selecione uma dose cadastrada e publicada pela farmácia.']);
        // Reference limits remain informational; no dose is automatically selected.
        return $item;
    }
}
