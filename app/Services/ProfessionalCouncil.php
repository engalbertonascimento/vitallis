<?php

namespace App\Services;

/** Siglas regionais utilizadas no cadastro; não equivale a consulta do registro. */
final class ProfessionalCouncil
{
    public const TYPES = [
        'CRM'=>'Medicina',
        'COREN'=>'Enfermagem',
        'CRF'=>'Farmácia',
        'CRO'=>'Odontologia',
        'CRP'=>'Psicologia',
        'CRN'=>'Nutrição',
        'CREFITO'=>'Fisioterapia e Terapia Ocupacional',
        'CREFONO'=>'Fonoaudiologia',
        'CRFA'=>'Fonoaudiologia',
        'CRBM'=>'Biomedicina',
        'CRTR'=>'Técnicos em Radiologia',
        'CREF'=>'Educação Física',
        'CRESS'=>'Serviço Social',
        'CRMV'=>'Medicina Veterinária',
        'CRBIO'=>'Biologia',
        'CRQ'=>'Química',
        'CRA'=>'Administração',
        'CRC'=>'Contabilidade',
        'CREA'=>'Engenharia e Agronomia',
        'CAU'=>'Arquitetura e Urbanismo',
        'CRT'=>'Técnicos Industriais',
        'OAB'=>'Advocacia',
    ];

    public static function normalize(string $value): string
    {
        return strtoupper(trim($value));
    }

    public static function options(): array
    {
        return array_map(fn($code,$label)=>['id'=>$code,'name'=>$code.' — '.$label],array_keys(self::TYPES),array_values(self::TYPES));
    }

    /** Aceita código anterior não catalogado exclusivamente para preservação do próprio cadastro. */
    public static function accepts(string $value, ?string $previous = null): bool
    {
        $value=self::normalize($value);
        return $value!=='' && (isset(self::TYPES[$value])
            || ($previous!==null && $value===self::normalize($previous)));
    }
}
