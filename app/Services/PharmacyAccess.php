<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class PharmacyAccess
{
    public const ROLES = [
        'pharmacy-pharmacist' => 'Farmacêutico(a)',
        'pharmacy-assistant' => 'Auxiliar de farmácia',
        'pharmacy-manager' => 'Gestor(a) de farmácia',
    ];

    public static function isRole(?string $slug): bool
    {
        return isset(self::ROLES[$slug ?? '']);
    }

    // Sem contexto de unidade válido, a resposta é sempre negativa.
    public static function contextAllows(User $user, string $permission, ?int $networkId = null, ?int $unitId = null): bool
    {
        $work = WorkContext::current($user);
        if (!$user->active || !$work || !$work->unit_id || !$work->network_id) return false;
        if (($networkId !== null && $networkId !== (int)$work->network_id)
            || ($unitId !== null && $unitId !== (int)$work->unit_id)) return false;

        $settings = DB::table('unit_settings as s')
            ->join('units as u', 'u.id', '=', 's.unit_id')
            ->join('networks as n', 'n.id', '=', 'u.network_id')
            ->where('u.id', (int)$work->unit_id)
            ->where('n.id', (int)$work->network_id)
            ->where('u.active', true)->whereNull('u.deleted_at')
            ->where('n.active', true)->whereNull('n.deleted_at')
            ->where('s.has_pharmacy', true)
            ->first(['s.has_medication_dispensing']);
        if (!$settings) return false;
        return !str_starts_with($permission, 'pharmacy.dispensing.') || (bool)$settings->has_medication_dispensing;
    }

    public static function allows(User $user, string $permission): bool
    {
        return str_starts_with($permission, 'pharmacy.')
            && self::contextAllows($user, $permission)
            && $user->hasPermission($permission);
    }

    // Opções previstas; as rotas funcionais serão implementadas nas próximas etapas.
    public static function sections(User $user): array
    {
        $sections = [
            'Cadastros' => ['pharmacy.medications.view','pharmacy.catalog.view'],
            'Estoque' => ['pharmacy.stock.view','pharmacy.lots.view','pharmacy.movements.view'],
            'Dispensação' => ['pharmacy.dispensing.view'],
            'Reposição e transferências' => ['pharmacy.replenishment.view','pharmacy.transfers.view'],
            'Solicitações de compra' => ['pharmacy.purchases.view'],
            'Inventário' => ['pharmacy.inventory.view'],
            'Relatórios' => ['pharmacy.reports.operational','pharmacy.reports.management'],
        ];
        return array_keys(array_filter($sections, fn($permissions) =>
            collect($permissions)->contains(fn($slug) => $user->hasPermission($slug))));
    }
}
