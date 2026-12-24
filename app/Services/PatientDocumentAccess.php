<?php
namespace App\Services;

use App\Models\{Patient,User};
use Illuminate\Support\Facades\DB;

class PatientDocumentAccess
{
    public const TYPES = ['administrative', 'clinical'];

    public function context(Patient $patient, User $actor): object
    {
        $work = PatientConditions::scope($patient, $actor);
        abort_unless($work && $patient->active && !$patient->deleted_at
            && $work->role_id && (int)$work->user_id === (int)$actor->id
            && $actor->hasPermission('patients.view')
            && DB::table('units')->where('id', $work->unit_id)
                ->where('network_id', $work->network_id)->where('active', true)
                ->whereNull('deleted_at')->exists(), 403);
        return $work;
    }

    public function allows(User $actor, string $type, string $action): bool
    {
        return in_array($type, self::TYPES, true)
            && in_array($action, ['view', 'create'], true)
            && $actor->hasPermission('patients.view')
            && ($type !== 'clinical' || $actor->hasPermission('medical_records.view'))
            && $actor->hasPermission("patient_documents.$type.$action");
    }
}
