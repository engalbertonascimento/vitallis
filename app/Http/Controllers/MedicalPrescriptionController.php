<?php

namespace App\Http\Controllers;

use App\Models\MedicalEncounter;
use App\Models\MedicalPrescription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PrescriptionCopy;
use App\Services\PrescriptionDuration;
use Illuminate\Validation\ValidationException;

class MedicalPrescriptionController extends Controller
{
    public function store(
        Request $request,
        MedicalEncounter $encounter
    ): RedirectResponse {
        $user = $request->user();

        if (! $user->hasPermission('prescriptions.create')) {
            abort(403, 'Sem permissão para registrar prescrições.');
        }

        $networkId = (int) $request->session()->get('active_network_id');
        $unitId = (int) $request->session()->get('active_unit_id');

        if (! $networkId || ! $unitId) {
            abort(403, 'Selecione uma unidade ativa.');
        }

        $hasContext = DB::table('user_contexts')
            ->where('user_id', $user->id)
            ->where('network_id', $networkId)
            ->where('unit_id', $unitId)
            ->exists();

        if (! $hasContext) {
            abort(403, 'Contexto de unidade não autorizado.');
        }

        if (
            (int) $encounter->network_id !== $networkId ||
            (int) $encounter->unit_id !== $unitId
        ) {
            abort(403, 'Atendimento pertencente a outra unidade.');
        }

        if ((int) $encounter->professional_user_id !== (int) $user->id) {
            abort(403, 'Somente o profissional responsável pode prescrever.');
        }

        // A cópia é uma ação adicional, não substitui a permissão de criar.
        $data = $request->validate([
            'copied_from_prescription_id' => ['nullable','integer','min:1'],
            'copy_reviewed' => PrescriptionCopy::reviewRules($request->filled('copied_from_prescription_id')),
            'general_instructions' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.pharmacy_medication_id' => ['nullable','integer','min:1'],
            'items.*.catalog_fingerprint' => ['nullable','string','size:64'],
            'items.*.authorized_quantity' => ['nullable','numeric','gt:0','decimal:0,3','max:999999999'],
            'items.*.medication_name' => ['required', 'string', 'max:255'],
            'items.*.presentation' => ['nullable', 'string', 'max:255'],
            'items.*.dose' => ['required', 'string', 'max:255'],
            'items.*.route' => ['required', 'string', 'max:50'],
            'items.*.frequency' => ['required', 'string', 'max:255'],
            'items.*.duration' => ['bail', 'required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (!PrescriptionDuration::valid($value)) $fail('Selecione uma duração válida do tratamento.');
            }],
            'items.*.instructions' => ['nullable', 'string', 'max:10000'],
        ], [
            'copy_reviewed.required' => 'Confirme a revisão dos medicamentos da prescrição copiada.',
            'copy_reviewed.accepted' => 'Confirme a revisão dos medicamentos da prescrição copiada.',
            'items.required' => 'Adicione ao menos um medicamento.',
            'items.min' => 'Adicione ao menos um medicamento.',
            'items.max' => 'O limite é de 30 medicamentos por prescrição.',
            'items.*.medication_name.required' => 'Informe o medicamento.',
            'items.*.dose.required' => 'Informe a dose e a unidade.',
            'items.*.route.required' => 'Informe a via de administração.',
            'items.*.frequency.required' => 'Informe a frequência.',
            'items.*.duration.required' => 'Selecione a duração do tratamento de cada medicamento.',
            'items.*.authorized_quantity.gt' => 'Informe quantidade total maior que zero.',
            'items.*.authorized_quantity.decimal' => 'A quantidade admite até três casas decimais.',
            'items.*.catalog_fingerprint.size' => 'Confira novamente o medicamento selecionado.',
            'items.*.*.max' => 'Um dos campos do medicamento excedeu o limite permitido.',
        ]);

        DB::transaction(function () use ($encounter, $user, $data, $networkId, $unitId) {
            if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_operational_lock')) \App\Services\PharmacyOperations::mutex();
            $lockedEncounter = MedicalEncounter::query()
                ->whereKey($encounter->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEncounter->status !== 'in_progress') {
                abort(422, 'O atendimento precisa estar em andamento.');
            }

            $sourceId = (int)($data['copied_from_prescription_id'] ?? 0);
            $copyWork = null;
            if ($sourceId) {
                abort_unless(PrescriptionCopy::authorized($user,$networkId,$unitId),403,'Sem permissão para copiar prescrições.');
                $copyWork = \App\Services\WorkContext::current($user);
                abort_unless($copyWork && $copyWork->role_id
                    && (int)$lockedEncounter->network_id === $networkId
                    && (int)$lockedEncounter->unit_id === $unitId
                    && (int)$lockedEncounter->professional_user_id === (int)$user->id,403);
                if (empty($data['copy_reviewed'])) {
                    throw ValidationException::withMessages(['copy_reviewed'=>'Revise os medicamentos e confirme a revisão da nova prescrição.']);
                }
                $source = PrescriptionCopy::source($sourceId,(int)$lockedEncounter->patient_id,$networkId,$unitId)
                    ->lockForUpdate()->firstOrFail();
                $origin = PrescriptionCopy::payload($source->status,$source->items,$source->general_instructions,
                    \App\Services\DynamicPrescriptionCatalog::options($networkId,$unitId));
                if ($origin['blocked']) throw ValidationException::withMessages(['copied_from_prescription_id'=>$origin['blocked']]);
            }

            $prescription = MedicalPrescription::create([
                'medical_encounter_id' => $lockedEncounter->id,
                'patient_id' => $lockedEncounter->patient_id,
                'network_id' => $networkId,
                'unit_id' => $unitId,
                'professional_user_id' => $user->id,
                'status' => 'registered',
                'general_instructions' => $data['general_instructions'] ?? null,
                'prescribed_at' => now(),
            ]);

            $catalog = collect($data['items'])->contains(fn($item)=>!empty($item['pharmacy_medication_id']))
                ? \App\Services\DynamicPrescriptionCatalog::options($networkId,$unitId) : [];
            $items=[];
            foreach ($data['items'] as $index=>$item) {
                if(!empty($item['pharmacy_medication_id'])){
                    $work=\App\Services\WorkContext::current($user);
                    abort_unless($work&&(int)$work->network_id===$networkId&&(int)$work->unit_id===$unitId,403);
                }
                $item=\App\Services\DynamicPrescriptionCatalog::check($item,$catalog,'items.'.$index.'.');
                $items[]=\App\Services\PharmacyOperations::normalizePrescription($item,$networkId,$unitId);
            }
            $prescription->items()->createMany($items);
            if ($sourceId) {
                DB::table('medical_prescription_copies')->insert([
                    'prescription_id'=>$prescription->id,'source_prescription_id'=>$sourceId,
                    'actor_user_id'=>$user->id,'actor_role_id'=>$copyWork->role_id,'reviewed_at'=>now(),
                ]);
            }
        });

        return redirect()->route('patients.show', [
            'patient' => $encounter->patient_id,
            'tab' => 'prescriptions',
        ])->with('success', 'Prescrição registrada com sucesso.');
    }
}