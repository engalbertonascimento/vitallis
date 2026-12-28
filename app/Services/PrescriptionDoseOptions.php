<?php

namespace App\Services;

use InvalidArgumentException;

final class PrescriptionDoseOptions
{
    public static function normalize(mixed $raw): array
    {
        if ($raw === null || $raw === '') return [];
        if (is_string($raw)) {
            if (strlen($raw)>3000) throw new InvalidArgumentException('Lista de doses muito longa.');
            $raw=preg_split('/[\r\n;]+/',trim($raw));
            $raw=array_values(array_filter(array_map('trim',$raw),fn($v)=>$v!==''));
        }
        if (!is_array($raw) || !array_is_list($raw) || count($raw)>40)
            throw new InvalidArgumentException('Informe até 40 doses, uma por linha.');
        $out=[];
        foreach ($raw as $v) {
            if (!is_string($v) || !preg_match('/^\d{1,9}(?:[.,]\d{1,6})?$/D',trim($v)))
                throw new InvalidArgumentException('Informe somente valores numéricos positivos, sem a unidade, um por linha.');
            $parts=explode('.',str_replace(',','.',trim($v)),2);
            $whole=ltrim($parts[0],'0');$frac=rtrim($parts[1]??'','0');
            $value=($whole===''?'0':$whole).($frac!==''?'.'.$frac:'');
            if ($value==='0' || (float)$value>999999999 || in_array($value,$out,true))
                throw new InvalidArgumentException('As doses devem ser positivas, válidas e sem repetição.');
            $out[]=$value;
        }
        return $out;
    }

    public static function labels(mixed $raw, ?string $unit): array
    {
        if ($unit===null || trim($unit)==='') return [];
        try {$values=self::normalize($raw);} catch (InvalidArgumentException) {return [];}
        $labels=array_map(fn($v)=>str_replace('.',',',$v).' '.$unit,$values);
        return array_filter($labels,fn($v)=>!preg_match('/^.{1,255}$/us',$v))?[]:$labels;
    }
}
