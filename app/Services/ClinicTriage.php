<?php

namespace App\Services;

use App\Models\{Appointment, NursingAssessment};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ClinicTriage
{
    public static function available(int $patient, int $network, int $unit)
    {
        return Appointment::query()->where('patient_id', $patient)
            ->where('network_id', $network)->where('unit_id', $unit)
            ->where('status', 'waiting')
            ->whereNotExists(fn($q) => $q->selectRaw('1')->from('nursing_assessments as n')
                ->whereColumn('n.appointment_id', 'appointments.id')
                ->whereColumn('n.patient_id', 'appointments.patient_id')
                ->whereColumn('n.network_id', 'appointments.network_id')
                ->whereColumn('n.unit_id', 'appointments.unit_id'));
    }

    public static function record(array $values): void
    {
        DB::transaction(function () use ($values) {
            $id = $values['appointment_id'] ?? null;
            $queue = self::available($values['patient_id'], $values['network_id'], $values['unit_id']);
            if ($id) {
                $row = $queue->whereKey($id)->lockForUpdate()->first();
                if (!$row || NursingAssessment::query()->where('appointment_id', $id)
                    ->where('patient_id', $row->patient_id)->where('unit_id', $row->unit_id)
                    ->where('network_id', $row->network_id)->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['appointment_id' =>
                        'Consulta indisponível ou já acolhida. Confira a fila antes de continuar.']);
                }
            } elseif ($queue->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['appointment_id' =>
                    'Selecione a consulta em espera para vincular o acolhimento.']);
            }
            NursingAssessment::create($values);
        }, 3);
    }
}
