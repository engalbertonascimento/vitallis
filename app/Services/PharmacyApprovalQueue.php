<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PharmacyApprovalQueue
{
    public const TABS = ['pending'=>'Pendentes de aprovação','returned'=>'Devolvidos para correção','history'=>'Histórico de aprovações'];

    public static function available(User $user): bool
    {
        // Visualizar a fila não autoriza validar: CRF e permissões técnicas continuam no serviço.
        return PharmacyMedication::canViewTab($user,'identificacao')
            && (PharmacyMedication::canCreate($user)||PharmacyMedication::allowed($user,'medications.manage'));
    }

    public static function maySeeHistory(User $user): bool
    {
        return self::available($user) && PharmacyMedication::canViewTab($user, 'historico');
    }

    public static function medications(User $user, string $tab, string $search = '')
    {
        abort_unless(isset(self::TABS[$tab]) && self::available($user), 403);
        if ($tab === 'history') abort_unless(self::maySeeHistory($user), 403);
        // O cadastro técnico é compartilhado pela rede, não pela unidade.
        // A unidade ativa ainda é obrigatória e validada por PharmacyMedication.
        $context = PharmacyMedication::scope($user);
        $network = $context->network_id;
        $events = DB::table('pharmacy_medication_events as e')
            ->where('e.network_id', $network)->where('e.action', 'status_changed')->where('e.section', 'situacao');
        $query = DB::table('pharmacy_medications as m')->where('m.network_id', $network);
        if ($tab === 'history') {
            $query->joinSub($events, 'ev', fn($j) => $j->on('ev.medication_id', '=', 'm.id')->on('ev.network_id', '=', 'm.network_id'))
                ->where('ev.before->status', 'submitted')->whereIn('ev.after->status', ['draft','active']);
        } else {
            $latest = (clone $events)->selectRaw('e.medication_id, MAX(e.id) AS event_id')->groupBy('e.medication_id');
            $query->leftJoinSub($latest, 'last_event', fn($j) => $j->on('last_event.medication_id', '=', 'm.id'))
                ->leftJoin('pharmacy_medication_events as ev', fn($j) => $j->on('ev.id', '=', 'last_event.event_id')->on('ev.network_id', '=', 'm.network_id'));
            if ($tab === 'pending') $query->where(fn($q)=>$q->where('m.status','submitted')->orWhere(fn($x)=>$x->where('m.status','active')->where('m.revision_status','submitted')));
            else $query->where(fn($q)=>$q->where(fn($x)=>$x->where('m.status','draft')->where('ev.before->status','submitted')->where('ev.after->status','draft'))
                ->orWhere(fn($x)=>$x->where('m.status','active')->where('m.revision_status','returned')));
        }
        if (trim($search) !== '') {
            $like = '%'.str_replace(['!','%','_'], ['!!','!%','!_'], Str::lower(Str::ascii(trim($search)))).'%';
            $query->where(fn($q) => $q->whereRaw("m.name_key LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("m.code_key LIKE ? ESCAPE '!'", [$like]));
        }
        return $query->leftJoin('users as actor','actor.id','=','ev.actor_id')
            ->leftJoin('units as origin', 'origin.id', '=', 'ev.unit_id')
            ->select('m.id','m.name','m.code','m.status','m.revision_status','ev.id as decision_id','ev.after as decision','ev.created_at as event_at','actor.name as actor','origin.name as origin')
            ->orderByDesc('ev.id')->orderBy('m.id')
            ->paginate(8, ['*'], 'med_page')->withQueryString();
    }
}
