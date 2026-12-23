<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEvolution;
use App\Models\MedicalEncounter;
use App\Services\ClinicalEvolutionWorkflow as Workflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalEvolutionWorkflowController extends Controller
{
    public function write(Request $request, MedicalEncounter $encounter): JsonResponse
    {
        $scope = Workflow::scope($request);
        $actor = $request->user();
        abort_unless($scope && (int)$encounter->network_id === $scope['network_id']
            && (int)$encounter->unit_id === $scope['unit_id']
            && (int)$encounter->professional_user_id === (int)$actor->id, 403);
        $kind = Workflow::activeType($actor);
        abort_unless($kind !== null, 403, 'Selecione uma função com uma única categoria de evolução autorizada.');

        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'revision' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'action' => ['required', 'in:save,complete'],
            'payload' => ['required', 'array'],
            ...collect(Workflow::payloadRules())->mapWithKeys(fn ($rule, $key) => ['payload.'.$key => $rule])->all(),
        ]);
        // Never persist arbitrary keys supplied under payload.
        $payload = array_intersect_key($data['payload'], array_flip(array_keys(Workflow::payloadRules())));
        abort_unless($payload['evolution_type'] === $kind, 403, 'Categoria incompatível com a função ativa.');
        $soap = Workflow::soap($payload);
        if ($data['action'] === 'complete' && !Workflow::hasContent($soap)) {
            throw ValidationException::withMessages(['payload' => 'Informe pelo menos uma informação clínica antes de concluir.']);
        }

        $response = DB::transaction(function () use ($encounter, $actor, $scope, $data, $payload, $kind, $soap) {
            $locked = MedicalEncounter::query()->whereKey($encounter->id)->lockForUpdate()->firstOrFail();
            abort_unless((int)$locked->network_id === $scope['network_id']
                && (int)$locked->unit_id === $scope['unit_id']
                && (int)$locked->professional_user_id === (int)$actor->id, 403);
            if ($locked->status !== 'in_progress') {
                abort(409, 'Atendimento não está em andamento. O rascunho salvo foi preservado.');
            }
            $token = $data['token'];
            $existing = DB::table('clinical_evolution_drafts')->where('token', $token)->lockForUpdate()->first();
            $active = DB::table('clinical_evolution_drafts')->where('medical_encounter_id', $locked->id)
                ->where('professional_user_id', $actor->id)->where('active_slot', 1)->lockForUpdate()->first();

            if ($existing && ((int)$existing->medical_encounter_id !== (int)$locked->id
                || (int)$existing->professional_user_id !== (int)$actor->id || !$existing->active_slot)) {
                abort(409, 'Este rascunho não está disponível. Reabra a tela.');
            }
            if ($active && $active->token !== $token) abort(409, 'Já existe outro rascunho deste atendimento. Reabra a tela.');
            if ($existing) {
                $previous = json_decode($existing->payload, true, 512, JSON_THROW_ON_ERROR);
                abort_unless(($previous['evolution_type'] ?? null) === $kind, 403, 'O rascunho pertence a outra categoria.');
            }
            $revision = (int)($existing->revision ?? 0);
            if ($revision !== (int)$data['revision']) abort(409, 'O rascunho foi atualizado em outra sessão. Reabra a tela.');
            $now = now();
            $values = [
                'revision' => $revision + 1,
                'active_slot' => 1,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'updated_at' => $now,
            ];
            $evolution = null;
            if ($data['action'] === 'complete') {
                $evolution = ClinicalEvolution::create(array_merge($soap, [
                    'medical_encounter_id' => $locked->id, 'patient_id' => $locked->patient_id,
                    'network_id' => $scope['network_id'], 'unit_id' => $scope['unit_id'],
                    'professional_user_id' => $actor->id, 'evolution_type' => $kind, 'recorded_at' => $now,
                ]));
                DB::table('clinical_evolution_snapshots')->insert([
                    'clinical_evolution_id' => $evolution->id,
                    'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                ]);
                // Keep a tombstone to reject late autosaves or repeated completion.
                $values['active_slot'] = null;
                $values['payload'] = null;
                $values['finalized_id'] = $evolution->id;
            }
            if ($existing) {
                $updated = DB::table('clinical_evolution_drafts')->where('token', $token)
                    ->where('revision', $revision)->where('active_slot', 1)->update($values);
                if ($updated !== 1) abort(409, 'Conflito de versão. Reabra a tela.');
            } else {
                DB::table('clinical_evolution_drafts')->insert($values + [
                    'token' => $token, 'medical_encounter_id' => $locked->id,
                    'professional_user_id' => $actor->id, 'created_at' => $now,
                ]);
            }
            return response()->json([
                'revision' => $revision + 1,
                'saved_at' => $now->format('d/m/Y H:i:s'),
                'completed' => (bool)$evolution,
                'evolution_id' => $evolution?->id,
            ]);
        }, 3);
        if ($data['action'] === 'complete') $request->session()->flash('success', 'Evolução clínica concluída com sucesso.');
        return $response;
    }

    public function addendum(Request $request, ClinicalEvolution $evolution): JsonResponse
    {
        $scope = Workflow::scope($request);
        $actor = $request->user();
        abort_unless($scope && (int)$evolution->network_id === $scope['network_id']
            && (int)$evolution->unit_id === $scope['unit_id']
            && (int)$evolution->professional_user_id === (int)$actor->id
            && Workflow::activeType($actor) === $evolution->evolution_type, 403);
        $data = $request->validate(['token' => ['required', 'uuid'], 'body' => ['required', 'string', 'max:15000']]);
        if (trim($data['body']) === '') throw ValidationException::withMessages(['body' => 'Informe o conteúdo do adendo.']);
        $response = DB::transaction(function () use ($actor, $scope, $evolution, $data) {
            $locked = ClinicalEvolution::query()->whereKey($evolution->id)->lockForUpdate()->firstOrFail();
            abort_unless((int)$locked->network_id === $scope['network_id'] && (int)$locked->unit_id === $scope['unit_id']
                && (int)$locked->professional_user_id === (int)$actor->id
                && Workflow::activeType($actor) === $locked->evolution_type, 403);
            $prior = DB::table('clinical_evolution_addenda')->where('request_token', $data['token'])->first();
            if ($prior) {
                abort_unless((int)$prior->clinical_evolution_id === (int)$locked->id
                    && (int)$prior->professional_user_id === (int)$actor->id && $prior->body === $data['body'], 409);
                return response()->json(['saved' => true], 200);
            }
            DB::table('clinical_evolution_addenda')->insert([
                'request_token' => $data['token'], 'clinical_evolution_id' => $locked->id,
                'professional_user_id' => $actor->id, 'body' => $data['body'], 'created_at' => now(),
            ]);
            return response()->json(['saved' => true], 201);
        }, 3);
        $request->session()->flash('success', 'Adendo registrado com sucesso.');
        return $response;
    }
}
