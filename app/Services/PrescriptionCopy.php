<?php

namespace App\Services;

use App\Models\MedicalPrescription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PrescriptionCopy
{
    public const PERMISSION = 'prescriptions.copy';

    // Reviewed is mandatory exclusively for a copy. A new prescription has no such checkbox.
    public static function reviewRules(bool $copyRequested): array
    {
        return $copyRequested ? ['required','accepted'] : ['exclude'];
    }

    public static function available(): bool
    {
        return Schema::hasTable('medical_prescription_copies')
            && DB::table('permissions')->where('slug', self::PERMISSION)->exists();
    }

    public static function authorized($actor, int $network, int $unit): bool
    {
        $work = WorkContext::current($actor);
        return $work && (int)$work->network_id === $network && (int)$work->unit_id === $unit
            && self::available()
            && $actor->hasPermission('patients.view', $network, $unit)
            && $actor->hasPermission('medical_records.view', $network, $unit)
            && $actor->hasPermission('prescriptions.view', $network, $unit)
            && $actor->hasPermission('prescriptions.create', $network, $unit)
            && $actor->hasPermission(self::PERMISSION, $network, $unit);
    }

    public static function source(int $id, int $patient, int $network, int $unit)
    {
        return MedicalPrescription::query()
            ->whereKey($id)->where('patient_id', $patient)
            ->where('network_id', $network)->where('unit_id', $unit)
            ->where('status', 'registered');
    }

    // Never silently substitute an inactive item or convert it into an external prescription.
    public static function payload(string $status, iterable $items, ?string $instructions, array $catalog): array
    {
        $fail = fn(string $reason) => ['blocked' => $reason, 'items' => [], 'general_instructions' => ''];
        if ($status !== 'registered') return $fail('Somente prescrições registradas podem ser copiadas.');
        $rows = [];
        foreach ($items as $item) {
            if (count($rows) >= 30) return $fail('A receita ultrapassa o limite de 30 medicamentos.');
            $row = [];
            foreach (['medication_name','presentation','dose','route','frequency','duration','instructions'] as $key)
                $row[$key] = (string)($item->{$key} ?? '');
            $id = (int)($item->pharmacy_medication_id ?? 0);
            if ($id) {
                $m = $catalog[$id] ?? null;
                if (!$m) return $fail('Medicamento indisponível no catálogo atual: '.$row['medication_name'].'. Crie uma nova prescrição.');
                if ($row['medication_name'] !== (string)$m['name']
                    || $row['presentation'] !== (string)$m['presentation']
                    || (string)($item->authorized_unit ?? '') !== (string)$m['unit']
                    || !in_array($row['dose'], $m['dose_options']??[], true)
                    || !in_array($row['route'], $m['routes'], true)
                    || !in_array($row['frequency'], $m['frequencies'], true)
                    || !is_numeric($item->authorized_quantity ?? null)
                    || (float)$item->authorized_quantity <= 0) {
                    return $fail('O cadastro ou os parâmetros de '.$row['medication_name'].' não correspondem aos atuais. Crie uma nova prescrição.');
                }
                $row['pharmacy_medication_id'] = $id;
                $row['catalog_fingerprint'] = $m['fingerprint'];
                $row['authorized_quantity'] = (string)$item->authorized_quantity;
            }
            $rows[] = $row;
        }
        if (!$rows) return $fail('A prescrição não tem medicamentos.');
        return ['blocked' => null, 'items' => $rows, 'general_instructions' => (string)$instructions];
    }

    public static function allergies(int $patient, int $network, int $unit): array
    {
        if (!Schema::hasTable('patient_clinical_entries')) return [];
        return DB::table('patient_clinical_entries')->where('patient_id',$patient)
            ->where('network_id',$network)->where('unit_id',$unit)
            ->where('kind','allergy')->whereIn('status',['active','monitoring'])
            ->orderBy('label')->pluck('label')->all();
    }
}
