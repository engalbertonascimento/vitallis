<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ClinicalEvolutionWorkflow
{
    public const TYPES = ['medical' => 'Médico(a)', 'nursing' => 'Enfermeiro(a)',
        'nutrition'=>'Nutrição','psychology'=>'Psicologia','physiotherapy'=>'Fisioterapia'];
    public const OPTIONS = [
        'situation' => ['Sem queixas no momento', 'Queixa persistente', 'Melhora dos sintomas', 'Piora dos sintomas', 'Nova queixa'],
        'general' => ['Bom estado geral', 'Regular estado geral', 'Mau estado geral'],
        'consciousness' => ['Alerta e orientado', 'Sonolento', 'Confuso', 'Rebaixamento do nível de consciência'],
        'assessment_choice' => ['Quadro estável', 'Evolução favorável', 'Sem alteração significativa', 'Necessita reavaliação', 'Agravamento clínico'],
        'symptoms' => ['Cefaleia', 'Febre', 'Náuseas', 'Vômitos', 'Tontura', 'Dispneia', 'Tosse', 'Dor abdominal', 'Fadiga', 'Diarreia', 'Dor torácica', 'Outros sintomas'],
        'conduct' => ['Orientações ao paciente', 'Manter acompanhamento', 'Reavaliação clínica', 'Monitorização de sinais vitais', 'Solicitação de exames', 'Prescrição registrada separadamente', 'Encaminhamento para especialista', 'Encaminhamento para urgência'],
    ];
    public const TEXT_FIELDS = ['subjective_text', 'objective_text', 'assessment_text', 'plan_text', 'notes'];

    public static function scope(Request $request): ?array
    {
        $actor = $request->user();
        if (!$actor || !$actor->hasPermission('patients.view') || !$actor->hasPermission('medical_records.view')
            || !$actor->hasPermission('medical_records.evolutions.view')) return null;

        $network = (int) $request->session()->get('active_network_id');
        $unit = (int) $request->session()->get('active_unit_id');
        $work=WorkContext::current($actor);
        if (!$network || !$unit || !$actor->active || !$work || $work->network_id!==$network || $work->unit_id!==$unit) return null;
        return ['network_id' => $network, 'unit_id' => $unit];
    }

    public static function allowedTypes($actor): array
    {
        if (!$actor || !$actor->hasPermission('medical_records.create')) return [];
        return array_filter(self::TYPES, fn ($label, $type) => $actor->hasPermission('medical_records.evolutions.'.$type), ARRAY_FILTER_USE_BOTH);
    }

    // A autorização da categoria é determinada pelo contexto de permissões ativo.
    // Não escolher arbitrariamente uma categoria quando o perfil tem ambas.
    public static function typeForPermissions(array $types): ?string
    {
        $types = array_intersect_key(self::TYPES, $types);
        return count($types) === 1 ? array_key_first($types) : null;
    }

    public static function activeType($actor): ?string
    {
        return self::typeForPermissions(self::allowedTypes($actor));
    }

    public static function payloadRules(): array
    {
        $rules = ['evolution_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'pain' => ['nullable', 'integer', 'min:0', 'max:10']];
        foreach (self::OPTIONS as $key => $options) {
            if (in_array($key, ['symptoms', 'conduct'], true)) {
                $rules[$key] = ['nullable', 'array', 'max:'.count($options)];
                $rules[$key.'.*'] = ['required', 'string', 'distinct', Rule::in($options)];
            } else $rules[$key] = ['nullable', 'string', Rule::in($options)];
        }
        foreach (self::TEXT_FIELDS as $field) $rules[$field] = ['nullable', 'string', 'max:5000'];
        return $rules;
    }

    public static function soap(array $p): array
    {
        $join = fn ($values) => implode(". ", array_filter($values, fn ($v) => $v !== null && trim((string) $v) !== ''));
        return [
            'subjective' => $join([$p['situation'] ?? null, !empty($p['symptoms']) ? 'Sintomas: '.implode(', ', $p['symptoms']) : null, $p['subjective_text'] ?? null]),
            'objective' => $join([$p['general'] ?? null, $p['consciousness'] ?? null, isset($p['pain']) && $p['pain'] !== '' ? 'Dor: '.$p['pain'].'/10' : null, $p['objective_text'] ?? null]),
            'assessment' => $join([$p['assessment_choice'] ?? null, $p['assessment_text'] ?? null]),
            'plan' => $join([!empty($p['conduct']) ? implode('; ', $p['conduct']) : null, $p['plan_text'] ?? null, $p['notes'] ?? null]),
        ];
    }

    public static function hasContent(array $soap): bool
    {
        foreach ($soap as $text) if (trim((string) $text) !== '') return true;
        return false;
    }
}
