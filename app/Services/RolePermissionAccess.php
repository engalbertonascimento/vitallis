<?php

namespace App\Services;

use App\Models\{Role, Unit, User};
use Illuminate\Support\Facades\DB;

final class RolePermissionAccess
{
    private const LOCAL_PREFIXES = [
        'dashboard.', 'patients.', 'appointments.', 'schedules.', 'specialties.',
        'service_locations.', 'medical_records.', 'prescriptions.', 'exams.', 'reports.', 'pharmacy.',
    ];
    private const RESERVED = ['medical_records.supervise', 'medical_records.write_outside_encounter'];

    public static function global(User $user): bool
    {
        return $user->active && $user->isVitallisAdmin();
    }
    public static function link(User $user): ?object
    {
        $work = WorkContext::current($user);
        if (!$user->active || !$work) return null;
        return DB::table('role_user as a')->join('roles as r','r.id','=','a.role_id')
            ->where('a.id',$work->link_id)->where('a.user_id',$user->id)->where('a.role_id',$work->role_id)
            ->where('a.active',true)->where('r.active',true)->whereNull('r.deleted_at')
            ->whereIn('r.slug',['network-admin','unit-manager'])
            ->first(['a.network_id','a.unit_id','r.slug']);
    }
    public static function units(User $user)
    {
        $query = Unit::query()->where('active',true)->whereHas('network',fn($q)=>$q->where('active',true));
        if (self::global($user)) return $query;
        $link=self::link($user);
        if (!$link || !$link->network_id || ($link->slug==='unit-manager' && !$link->unit_id))
            return $query->whereRaw('1=0');
        return $query->where('network_id',$link->network_id)
            ->when($link->unit_id,fn($q)=>$q->whereKey($link->unit_id));
    }
    public static function unit(User $user, Unit $unit): bool
    {
        return self::units($user)->whereKey($unit->id)->exists();
    }
    public static function network(User $user, int $networkId): bool
    {
        if (self::global($user)) return true;
        $link=self::link($user);
        return $link && $link->slug==='network-admin' && !$link->unit_id
            && (int)$link->network_id===$networkId;
    }
    public static function roleInUnit(Role $role, Unit $unit): bool
    {
        if (!$role->active || $role->slug==='vitallis-admin') return false;
        return match($role->scope_type) {
            'global' => $role->network_id===null && $role->unit_id===null,
            'network' => (int)$role->network_id===(int)$unit->network_id && $role->unit_id===null,
            'unit' => (int)$role->network_id===(int)$unit->network_id && (int)$role->unit_id===(int)$unit->id,
            default => false,
        };
    }
    public static function createScope(User $user,string $scope,?int $networkId,?int $unitId): bool
    {
        if (!$user->hasPermission('roles.manage')) return false;
        return match($scope){
            'global'=>self::global($user),
            'network'=>$networkId && self::network($user,$networkId),
            'unit'=>$networkId && $unitId && self::units($user)->whereKey($unitId)->where('network_id',$networkId)->exists(),
            default=>false,
        };
    }
    public static function defaults(User $user,Role $role,Unit $unit): bool
    {
        return self::unit($user,$unit) && self::roleInUnit($role,$unit)
            && self::createScope($user,$role->scope_type,$role->network_id===null?null:(int)$role->network_id,$role->unit_id===null?null:(int)$role->unit_id);
    }
    public static function change(User $user,string $slug): bool
    {
        if (self::global($user)) return true;
        if (in_array($slug,self::RESERVED,true)) return false;
        foreach (self::LOCAL_PREFIXES as $prefix) if (str_starts_with($slug,$prefix)) return true;
        return false;
    }
}
