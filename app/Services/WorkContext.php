<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WorkContext
{
    // O vínculo delimita o papel. Os locais pertencem à pessoa e à unidade.
    public static function options(int $id): array
    {
        $sql = <<<'SQL'
SELECT a.id AS link_id, a.user_id, r.id AS role_id, r.slug, r.name AS role_name,
 n.id AS network_id, n.name AS network_name, u.id AS unit_id, u.name AS unit_name,
 s.id AS location_id, s.name AS location_name
FROM role_user a
JOIN roles r ON r.id=a.role_id AND r.active=1 AND r.deleted_at IS NULL
LEFT JOIN networks n ON n.id=a.network_id AND n.active=1 AND n.deleted_at IS NULL
LEFT JOIN units u ON u.network_id=n.id AND (a.unit_id IS NULL OR u.id=a.unit_id)
 AND u.active=1 AND u.deleted_at IS NULL
LEFT JOIN (
 SELECT l.id,l.name,l.unit_id FROM service_locations l
 JOIN service_location_user x ON x.service_location_id=l.id
 WHERE x.user_id=? AND x.active=1 AND l.active=1 AND l.deleted_at IS NULL
) s ON s.unit_id=u.id
WHERE a.active=1 AND a.user_id=? AND (
 (r.slug='vitallis-admin' AND r.scope_type='global' AND a.network_id IS NULL AND a.unit_id IS NULL)
 OR (r.slug<>'vitallis-admin' AND u.id IS NOT NULL
 AND (r.scope_type='global' OR (r.network_id=n.id AND
 (r.scope_type='network' OR (r.scope_type='unit' AND r.unit_id=u.id)))))
)
AND (r.slug NOT IN ('pharmacy-pharmacist','pharmacy-assistant','pharmacy-manager')
 OR EXISTS (SELECT 1 FROM unit_settings ps WHERE ps.unit_id=u.id AND ps.has_pharmacy=1))
ORDER BY CASE WHEN r.slug='vitallis-admin' THEN 0 ELSE 1 END, r.name,n.name,u.name,s.name,a.id,s.id
SQL;
        $rows=[];
        foreach(DB::select($sql,[$id,$id]) as $row){
            if (str_starts_with($row->slug, 'demo-v1-') && !app()->environment('local','testing')) continue;
            foreach(['user_id','role_id','link_id','network_id','unit_id','location_id'] as $k)
                $row->$k=(int)$row->$k;
            $key=self::key($row);
            $rows[$key] ??= $row;
        }
        return array_values($rows);
    }

    /**
     * Inicializa um contexto completo no login, sem abrir o seletor.
     * A tabela existente guarda rede/unidade, não função/setor.
     * Em caso de empate, mantém a ordem determinística de options().
     */
    public static function initializeLogin(Request $request,int $userId): ?object
    {
        $options=self::options($userId);
        $request->attributes->set('work.options',$options);
        $row=$options[0] ?? null;
        $stored=DB::table('user_contexts')->where('user_id',$userId)->first();
        if(!$row){
            // Não mantenha referência persistida a um contexto que perdeu autorização.
            if($stored) DB::table('user_contexts')->where('user_id',$userId)->delete();
            return null;
        }
        if($row->slug!=='vitallis-admin'){
            if($stored && $stored->network_id && $stored->unit_id){
                foreach($options as $option){
                    if($option->network_id===(int)$stored->network_id
                        && $option->unit_id===(int)$stored->unit_id){
                        $row=$option;
                        break;
                    }
                }
            }
            DB::table('user_contexts')->updateOrInsert(['user_id'=>$userId],[
                'network_id'=>$row->network_id ?: null,
                'unit_id'=>$row->unit_id ?: null,
                'selected_at'=>now(),
                'updated_at'=>now(),
                'created_at'=>$stored?->created_at ?? now(),
            ]);
        }
        self::activate($request,$row);
        return $row;
    }

    public static function key(object $row): string
    {
        return implode('/',[$row->role_id,$row->network_id,$row->unit_id,$row->location_id]);
    }

    public static function find(array $options,string $key): ?object
    {
        foreach($options as $row) if(self::key($row)===$key) return $row;
        return null;
    }

    public static function current($user): ?object
    {
        if(!app()->bound('request')) return null;
        $row=request()->attributes->get('work.current');
        return $row && $row->user_id===(int)$user->id ? $row : null;
    }

    public static function activate(Request $request,object $row): void
    {
        $request->attributes->set('work.current',$row);
        $request->session()->put([
            'work.key'=>self::key($row),'active_role_id'=>$row->role_id,
            'active_network_id'=>$row->network_id ?: null,
            'active_unit_id'=>$row->unit_id ?: null,
            'active_service_location_id'=>$row->location_id ?: null,
        ]);
    }
}
