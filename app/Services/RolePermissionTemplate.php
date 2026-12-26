<?php

namespace App\Services;

use App\Models\{Permission,Role,Unit,User};
use Illuminate\Support\Facades\DB;

/** Modelos são uma cópia revisável, não um vínculo de autorização entre funções. */
final class RolePermissionTemplate
{
    public static function compatible(Role $source,string $scope,?int $networkId,?int $unitId): bool
    {
        if(!$source->active||$source->slug==='vitallis-admin')return false;
        if($source->scope_type==='global')
            return $source->network_id===null&&$source->unit_id===null;
        if($scope==='global'||!$networkId||(int)$source->network_id!==$networkId)return false;
        if($source->scope_type==='network')return $source->unit_id===null;
        return $scope==='unit'&&$unitId!==null&&$source->scope_type==='unit'&&(int)$source->unit_id===$unitId;
    }

    /**
     * Retorna somente funções disponíveis nos contextos autorizados.
     * Nunca lê exceções individuais; descarta permissões reservadas para o ator.
     * Para unidade, copia o resultado da função na unidade selecionada.
     */
    public static function options(User $actor,string $mode,?Role $target=null,?Unit $unit=null): array
    {
        if(!in_array($mode,['create','unit','defaults'],true))return [];
        if($mode==='create'&&!$actor->hasPermission('roles.manage'))return [];
        if($mode==='unit'&&(!$actor->hasPermission('unit_permissions.manage')||!$unit||!$target
            ||!RolePermissionAccess::unit($actor,$unit)||!RolePermissionAccess::roleInUnit($target,$unit)))return [];
        if($mode==='defaults'&&(!$unit||!$target||!RolePermissionAccess::defaults($actor,$target,$unit)))return [];

        $units=RolePermissionAccess::units($actor)->get(['id','network_id']);
        $unitIds=$units->pluck('id')->map(fn($id)=>(int)$id)->all();
        $networkIds=$units->pluck('network_id')->map(fn($id)=>(int)$id)->unique()->values()->all();
        $roles=Role::query()->where('active',true)->where('slug','!=','vitallis-admin')
            ->when($target,fn($q)=>$q->where('id','!=',$target->id))
            ->where(fn($q)=>$q->where(fn($g)=>$g->where('scope_type','global')->whereNull('network_id')->whereNull('unit_id'))
                ->orWhere(fn($n)=>$n->where('scope_type','network')->whereIn('network_id',$networkIds)->whereNull('unit_id'))
                ->orWhere(fn($u)=>$u->where('scope_type','unit')->whereIn('unit_id',$unitIds)->whereIn('network_id',$networkIds)))
            ->orderBy('name')->with('permissions:id,slug')->get();
        $roles=$roles->filter(function(Role $source)use($mode,$unit,$target,$units){
            if($mode==='unit')return RolePermissionAccess::roleInUnit($source,$unit);
            if($mode==='defaults')return self::compatible($source,$target->scope_type,
                $target->network_id===null?null:(int)$target->network_id,$target->unit_id===null?null:(int)$target->unit_id);
            if($source->scope_type==='global')return self::compatible($source,'global',null,null);
            // Também valida a coerência do par rede/unidade da função de origem.
            return $units->contains(fn($u)=>self::compatible($source,'unit',(int)$u->network_id,(int)$u->id));
        });
        $allowedIds=Permission::query()->get(['id','slug'])
            ->filter(fn($p)=>RolePermissionAccess::change($actor,$p->slug))->pluck('id')
            ->map(fn($id)=>(int)$id)->flip();
        $overrides=$mode==='unit'?DB::table('unit_permission_overrides')->where('unit_id',$unit->id)
            ->whereIn('role_id',$roles->pluck('id'))->get(['role_id','permission_id','allowed'])->groupBy('role_id'):collect();
        return $roles->map(function(Role $source)use($allowedIds,$overrides,$mode){
            $ids=[];
            foreach($source->permissions as $p)if($allowedIds->has((int)$p->id))$ids[(int)$p->id]=true;
            if($mode==='unit')foreach($overrides->get($source->id,collect()) as $row){
                $id=(int)$row->permission_id;if(!$allowedIds->has($id))continue;
                if($row->allowed)$ids[$id]=true;else unset($ids[$id]);
            }
            return ['id'=>(int)$source->id,'name'=>$source->name,'scope'=>$source->scope_type,
                'network_id'=>$source->network_id===null?null:(int)$source->network_id,
                'unit_id'=>$source->unit_id===null?null:(int)$source->unit_id,'allowed'=>array_keys($ids)];
        })->values()->all();
    }
}
