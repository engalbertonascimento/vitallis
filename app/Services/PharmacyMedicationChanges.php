<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class PharmacyMedicationChanges
{
    private const NUMERIC = ['category_id','class_id','form_id','measure_id','pack_quantity','reference_id','related_medication_id','amount','quantity','dose_measure_id','dose_min','dose_max','interval_min','interval_max','minimum','maximum','reorder','lead_days','temperature_min','temperature_max'];
    private const LABELS = [
        'name'=>'Nome principal','trade_name'=>'Nome comercial','code'=>'Código interno','external_code'=>'Código externo',
        'presentation'=>'Apresentação','category_id'=>'Categoria','class_id'=>'Classe terapêutica','form_id'=>'Forma farmacêutica',
        'measure_id'=>'Unidade de medida','pack_quantity'=>'Quantidade por apresentação','reference_id'=>'Referência',
        'related_medication_id'=>'Medicamento associado','amount'=>'Concentração','quantity'=>'Quantidade','registration'=>'Registro',
        'barcode'=>'Código de barras','kind'=>'Tipo de vínculo','items'=>'Itens vinculados','fields'=>'Dados de prescrição','routes'=>'Vias permitidas',
        'frequencies'=>'Frequências permitidas','reference_posology'=>'Posologia de referência','dose_min'=>'Dose mínima','dose_max'=>'Dose máxima',
        'dose_options'=>'Doses selecionáveis','dose_measure_id'=>'Unidade de dose','interval_min'=>'Intervalo mínimo','interval_max'=>'Intervalo máximo','instructions'=>'Orientações',
        'technical_reference'=>'Fonte técnica','control_class'=>'Classificação informada','control_reference'=>'Fonte técnica vigente',
        'high_alert_reason'=>'Justificativa de alta vigilância','review_status'=>'Situação da revisão','interaction_status'=>'Situação das interações',
        'contraindication_status'=>'Situação das contraindicações','alert_level'=>'Nível de alerta','interactions'=>'Interações',
        'contraindications'=>'Contraindicações','alerts'=>'Alertas','ncm'=>'NCM','cst'=>'CST','cfop'=>'CFOP','notes'=>'Observações',
        'approved'=>'Parâmetros aprovados','proposal'=>'Proposta de parâmetros','minimum'=>'Estoque mínimo','maximum'=>'Estoque máximo',
        'reorder'=>'Ponto de reposição','lead_days'=>'Prazo de reposição','conservation'=>'Conservação','temperature_min'=>'Temperatura mínima',
        'temperature_max'=>'Temperatura máxima',
    ];

    private static function normalize(mixed $value, string $field=''):mixed
    {
        if(is_array($value)){
            if(array_is_list($value))return array_map(fn($v)=>self::normalize($v),$value);
            $result=[];
            foreach($value as $k=>$v){
                if($v===null||$v==='')continue;
                $result[$k]=self::normalize($v,(string)$k);
            }
            ksort($result);
            return $result;
        }
        if(in_array($field,self::NUMERIC,true)&&is_numeric($value))return sprintf('%.6F',(float)$value);
        if(isset(PharmacyMedication::FLAGS[$field])&&in_array($value,[0,1,'0','1',false,true],true))return (bool)$value;
        return $value;
    }

    public static function same(array $a,array $b):bool{return self::normalize($a)===self::normalize($b);}

    public static function stockData(?object $row):array
    {
        return ['approved'=>PharmacyMedication::decode($row->approved??null),'proposal'=>PharmacyMedication::decode($row->proposal??null)];
    }

    private static function eventData(string $tab,?string $json):array
    {
        $data=PharmacyMedication::decode($json);
        if($tab==='estoque')return self::stockData((object)$data);
        return $data;
    }

    private static function fieldDiff(array $before,array $after,string $prefix=''):array
    {
        $diff=[];
        foreach(array_unique(array_merge(array_keys($before),array_keys($after))) as $key){
            $a=$before[$key]??null;$b=$after[$key]??null;
            if(self::same([$key=>$a],[$key=>$b]))continue;
            $label=self::LABELS[$key]??PharmacyMedication::FLAGS[$key]??str_replace('_',' ',(string)$key);
            $label=$prefix.$label;
            if(in_array($key,['fields','approved','proposal'],true)){
                $diff=array_merge($diff,self::fieldDiff((array)$a,(array)$b,$label.' · '));
                continue;
            }
            $diff[]=['label'=>$label,'field'=>(string)$key,'before'=>$a,'after'=>$b];
        }
        return $diff;
    }

    public static function review(User $user,int $id):array
    {
        $c=PharmacyMedication::scope($user);
        $row=PharmacyMedication::get($user,$id);
        if($row->status==='active'&&($row->revision_status??null)){
            $sections=[];
            foreach(PharmacyMedication::revisionComparison($user,$id) as $tab=>$values){
                $diff=self::fieldDiff($values['before'],$values['after']);
                if($diff)$sections[$tab]=$diff;
            }
            return ['revision'=>true,'sections'=>$sections];
        }
        abort_unless(in_array($row->status,['submitted','draft'],true),422);
        $tabs=array_values(array_filter(array_keys(PharmacyMedication::TABS),fn($tab)=>$tab!=='historico'&&$tab!=='estoque'&&PharmacyMedication::canViewTab($user,$tab)));
        return self::summarize($c,$id,$tabs);
    }

    private static function summarize(object $c,int $id,array $tabs):array
    {
        $base=DB::table('pharmacy_medication_events')->where('network_id',$c->network_id)->where('medication_id',$id);
        $last=(clone $base)->where('action','status_changed')->where('section','situacao')->where('after->status','active')->max('id');
        $events=(clone $base)->where('id','>',(int)$last)->whereIn('action',['created','updated','stock_propose','stock_approve','stock_accept'])
            ->whereIn('section',$tabs)->where(fn($q)=>$q->where('section','!=','estoque')->orWhere('unit_id',$c->unit_id))
            ->orderBy('id')->get(['section','before','after']);
        $sections=[];
        foreach($events as $event){
            $tab=$event->section;
            if(!isset($sections[$tab]))$sections[$tab]=['before'=>self::eventData($tab,$event->before),'after'=>[]];
            $sections[$tab]['after']=self::eventData($tab,$event->after);
        }
        $changes=[];
        foreach($sections as $tab=>$snapshots){
            $diff=self::fieldDiff($snapshots['before'],$snapshots['after']);
            if($diff)$changes[$tab]=$diff;
        }
        return ['revision'=>$last!==null,'sections'=>$changes];
    }

    public static function display(mixed $value,string $field,array $options):string
    {
        if($value===null||$value===''||$value===[])return '—';
        if(is_bool($value))return $value?'Sim':'Não';
        $kinds=['category_id'=>'categorias','class_id'=>'classes-terapeuticas','form_id'=>'formas-farmaceuticas','measure_id'=>'unidades-de-medida','dose_measure_id'=>'unidades-de-medida','related_medication_id'=>'medicamentos'];
        if(isset($kinds[$field])&&!is_array($value)){
            $item=collect($options[$kinds[$field]]??[])->firstWhere('id',$value);
            return $item?($item->name??((array)$item)['name']):'Registro #'.$value;
        }
        if(is_array($value)){
            if(array_is_list($value))return implode("\n",array_map(fn($v)=>self::display($v,$field,$options),$value));
            $parts=[];
            foreach($value as $k=>$v){
                if($v===null||$v==='')continue;
                $kind=$field==='routes'?'vias-de-administracao':($field==='frequencies'?'frequencias':null);
                if($k==='reference_id'){
                    $found=null;
                    foreach($kind?[$kind]:['principios-ativos','fabricantes','vias-de-administracao','frequencias'] as $catalog)
                        if($found=collect($options[$catalog]??[])->firstWhere('id',$v))break;
                    $text=$found?($found->name??((array)$found)['name']):'Registro #'.$v;
                }else $text=self::display($v,(string)$k,$options);
                $parts[]=(self::LABELS[$k]??(string)$k).': '.$text;
            }
            return implode(' · ',$parts);
        }
        if(!in_array($field,['review_status','interaction_status','contraindication_status','alert_level','kind','conservation'],true))return (string)$value;
        return match((string)$value){'pending'=>'Pendente','reviewed'=>'Revisado','not_assessed'=>'Não avaliado','documented'=>'Documentado','not_identified'=>'Não identificado','info'=>'Informativo','warning'=>'Atenção','high'=>'Alto','accessory'=>'Acessório','related'=>'Relacionado','temperature_controlled'=>'Temperatura controlada','other'=>'Outro',default=>(string)$value};
    }
}
