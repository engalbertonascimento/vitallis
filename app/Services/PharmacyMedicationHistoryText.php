<?php

namespace App\Services;

// Formatação de leitura apenas. Não altera o conteúdo da auditoria.
final class PharmacyMedicationHistoryText
{
    private const LABELS=[
        'id'=>'Identificador','medication_id'=>'Medicamento (ID)','network_id'=>'Rede (ID)','unit_id'=>'Unidade (ID)',
        'role_id'=>'Função (ID)','actor_id'=>'Responsável (ID)','created_by'=>'Criado por (ID)','updated_by'=>'Atualizado por (ID)',
        'created_at'=>'Criado em','updated_at'=>'Atualizado em','validated_by'=>'Validado por (ID)','validated_at'=>'Validado em',
        'version'=>'Versão','status'=>'Situação','published_status'=>'Situação vigente','revision_status'=>'Situação da revisão',
        'revision'=>'Revisão técnica','reason'=>'Motivo','name'=>'Nome principal','name_key'=>'Chave de pesquisa do nome',
        'trade_name'=>'Nome comercial','code'=>'Código interno','code_key'=>'Chave de pesquisa do código','external_code'=>'Código externo',
        'presentation'=>'Apresentação','category_id'=>'Categoria (ID)','class_id'=>'Classe terapêutica (ID)','form_id'=>'Forma farmacêutica (ID)',
        'measure_id'=>'Unidade de medida (ID)','pack_quantity'=>'Quantidade por apresentação','reference_id'=>'Referência (ID)',
        'related_medication_id'=>'Medicamento associado (ID)','amount'=>'Concentração','quantity'=>'Quantidade',
        'registration'=>'Registro','barcode'=>'Código de barras','kind'=>'Tipo de vínculo','slot'=>'Tipo de referência',
        'items'=>'Itens vinculados','fields'=>'Dados de prescrição','routes'=>'Vias permitidas','frequencies'=>'Frequências permitidas',
        'reference_posology'=>'Posologia de referência','dose_min'=>'Dose mínima','dose_max'=>'Dose máxima','dose_measure_id'=>'Unidade de dose (ID)',
        'interval_min'=>'Intervalo mínimo (minutos)','interval_max'=>'Intervalo máximo (minutos)','instructions'=>'Orientações',
        'technical_reference'=>'Fonte técnica','control_class'=>'Classificação informada','control_reference'=>'Fonte técnica vigente',
        'high_alert_reason'=>'Justificativa de alta vigilância','review_status'=>'Situação da revisão técnica',
        'interaction_status'=>'Avaliação de interações','contraindication_status'=>'Avaliação de contraindicações',
        'alert_level'=>'Nível de alerta','interactions'=>'Interações','contraindications'=>'Contraindicações','alerts'=>'Alertas',
        'ncm'=>'NCM','cst'=>'CST','cfop'=>'CFOP','notes'=>'Observações','approved'=>'Parâmetros aprovados','proposal'=>'Proposta de parâmetros',
        'minimum'=>'Estoque mínimo','maximum'=>'Estoque máximo','reorder'=>'Ponto de reposição','lead_days'=>'Prazo de reposição (dias)',
        'conservation'=>'Conservação','temperature_min'=>'Temperatura mínima (°C)','temperature_max'=>'Temperatura máxima (°C)',
        'configuration'=>'Configurações','prescribing'=>'Prescrição','safety'=>'Segurança','fiscal'=>'Fiscal','revision_data'=>'Dados da revisão',
    ];
    private const STATES=[
        'draft'=>'Rascunho','submitted'=>'Aguardando validação','active'=>'Ativo','inactive'=>'Inativo','returned'=>'Devolvido',
        'pending'=>'Pendente','reviewed'=>'Revisado','not_assessed'=>'Não avaliado','documented'=>'Documentado',
        'not_identified'=>'Não identificado','info'=>'Informativo','warning'=>'Atenção','high'=>'Prioritário',
        'accessory'=>'Acessório','related'=>'Relacionado','temperature_controlled'=>'Temperatura controlada','other'=>'Outro',
        'ingredient'=>'Princípio ativo','manufacturer'=>'Fabricante','route'=>'Via de administração','frequency'=>'Frequência',
    ];
    public static function format(?string $json):string
    {
        if($json===null||$json==='')return '—';
        try{$data=json_decode($json,true,512,JSON_THROW_ON_ERROR);}
        catch(\JsonException){return 'Registro original: '.$json;}
        return self::render($data);
    }
    private static function render(mixed $data,string $key='',int $depth=0):string
    {
        if($data===null||$data==='')return 'Não informado';
        if(is_bool($data)||(isset(PharmacyMedication::FLAGS[$key])&&in_array($data,[0,1,'0','1'],true)))return (bool)$data?'Sim':'Não';
        // Os dados de estoque podem conter JSON adicional gravado como texto.
        if(is_string($data)&&in_array($key,['approved','proposal','configuration','prescribing','safety','fiscal','revision_data'],true)){
            try{$nested=json_decode($data,true,512,JSON_THROW_ON_ERROR);if(is_array($nested))$data=$nested;}catch(\JsonException){}
        }
        if(is_array($data)){
            if(!$data)return 'Nenhum registro';
            $lines=[];
            foreach($data as $k=>$value){
                $label=is_int($k)?'Item '.($k+1):(self::LABELS[$k]??PharmacyMedication::FLAGS[$k]??PharmacyMedication::TABS[$k]??ucfirst(str_replace('_',' ',$k)));
                $text=self::render($value,(string)$k,$depth+1);
                $lines[]=$label.': '.(str_contains($text,"\n")?"\n  ".str_replace("\n","\n  ",$text):$text);
            }
            return implode("\n",$lines);
        }
        if(in_array($key,['status','published_status','revision_status','review_status','interaction_status','contraindication_status','alert_level','kind','slot','conservation'],true))
            return self::STATES[(string)$data]??(string)$data;
        return (string)$data;
    }
}
