<?php

namespace App\Services;

/** Representação textual estável, preservada no histórico da prescrição. */
final class PrescriptionDuration
{
    public const PRESETS = ['Dose única','1 dia','3 dias','5 dias','7 dias','10 dias','14 dias','15 dias','30 dias','60 dias','90 dias','Uso contínuo'];
    public const UNITS = [
        'hours'=>['hora','horas'],
        'days'=>['dia','dias'],
        'weeks'=>['semana','semanas'],
        'months'=>['mês','meses'],
    ];

    public static function valid(mixed $value): bool
    {
        if (!is_string($value)) return false;
        if (in_array($value,self::PRESETS,true)) return true;
        if (!preg_match('/^([1-9][0-9]{0,3}) (.+)$/uD',$value,$m)) return false;
        foreach (self::UNITS as $labels) {
            if ($m[2] === $labels[(int)$m[1]===1?0:1]) return true;
        }
        return false;
    }
}
