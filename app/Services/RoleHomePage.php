<?php

namespace App\Services;

use App\Models\{Role,Unit,User};
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\{DB,Route,Schema};

final class RoleHomePage
{
    // Catálogo fechado: somente páginas GET de entrada, nunca URLs ou IDs recebidos do cliente.
    // [rótulo, rota, permissões (todas), permissões (qualquer), exige unidade, parâmetro fixo]
    private static function catalog(): array
    {
        $pages=[
            'dashboard'=>['Dashboard','dashboard',['dashboard.view'],[],false,[]],
            'patients'=>['Pacientes','patients.index',['patients.view'],[],false,[]],
            'appointments'=>['Agenda','appointments.index',['appointments.view'],[],true,[]],
            'attendance'=>['Lista de atendimento','attendance.index',['appointments.view'],[],true,[]],
            'schedules'=>['Grades de agenda','schedules.index',['schedules.view'],[],true,[]],
            'users'=>['Usuários','users.index',['users.view'],[],false,[]],
            'units'=>['Unidades','units.index',['unit.view'],[],false,[]],
            'registries'=>['Demais cadastros','registries.index',[],['specialties.view','service_locations.view'],false,[]],
            'specialties'=>['Especialidades','specialties.index',['specialties.view'],[],false,[]],
            'locations'=>['Setores e locais','service-locations.index',['service_locations.view'],[],false,[]],
            'roles'=>['Funções e Permissões','roles.index',['roles.view'],[],false,[]],
            'unit-settings'=>['Configurações da unidade','unit-settings.index',['unit_settings.view'],[],false,[]],
            'warehouse'=>['Almoxarifado · Estoque','warehouse.index',['warehouse.view'],[],true,[]],
            'assets'=>['Patrimônio · Bens','assets.index',['assets.view'],[],true,[]],
            'networks'=>['Redes','networks.index',['network.view'],[],false,[]],
            'pharmacy-medications'=>['Farmácia · Medicamentos','pharmacy.medications.index',['pharmacy.view','pharmacy.medications.view'],[],true,[]],
        ];
        foreach(PharmacyCatalog::KINDS as $kind=>$label){
            $pages['pharmacy-catalog-'.$kind]=['Farmácia · '.$label,'pharmacy.catalog.index',['pharmacy.view','pharmacy.catalog.view'],[],true,['kind'=>$kind]];
        }
        foreach(PharmacyOperations::PAGES as $section=>[$label,$slugs]){
            $pages['pharmacy-op-'.$section]=['Farmácia · '.$label,'pharmacy.operations.index',['pharmacy.view'],array_map(fn($s)=>'pharmacy.'.$s,$slugs),true,['section'=>$section]];
        }
        return $pages;
    }

    private static function eligible(string $key,array $page,string $role,int $unit,callable $allows,?object $settings): bool
    {
        if(!Route::has($page[1]) || ($page[4]&&!$unit)) return false;
        if($key==='dashboard'&&PharmacyAccess::isRole($role)) return false;
        if($key==='networks'&&$role!=='vitallis-admin') return false;
        if($key==='unit-settings'&&!class_exists(UnitSettingsAccess::class)) return false;
        if($key==='unit-settings'&&!in_array($role,['vitallis-admin','network-admin','unit-manager'],true)) return false;
        if($key==='warehouse'&&(!in_array($role,['network-admin','unit-manager','demo-v1-estoque'],true)||!($settings?->has_warehouse??false))) return false;
        if(str_starts_with($key,'pharmacy-')&&!($settings?->has_pharmacy??false)) return false;
        if(str_starts_with($key,'pharmacy-op-')&&!Schema::hasTable('pharmacy_operations')) return false;
        foreach($page[2] as $slug) if(!$allows($slug)) return false;
        if($page[3]&&!collect($page[3])->contains(fn($slug)=>$allows($slug))) return false;
        return true;
    }

    public static function configured(int $role,int $unit): ?string
    {
        if(!$unit||!Schema::hasTable('role_unit_home_pages')) return null;
        return DB::table('role_unit_home_pages')->where('role_id',$role)->where('unit_id',$unit)->value('page_key');
    }

    // Na configuração, avalia somente o padrão e as exceções da função, não os acessos do gestor.
    public static function options(Role $role,Unit $unit): array
    {
        $default=$role->permissions()->pluck('permissions.slug')->all();
        $overrides=DB::table('unit_permission_overrides as o')->join('permissions as p','p.id','=','o.permission_id')
            ->where('o.role_id',$role->id)->where('o.unit_id',$unit->id)->pluck('o.allowed','p.slug')->all();
        $settings=DB::table('unit_settings')->where('unit_id',$unit->id)->first();
        $allows=static function($slug)use($default,$overrides,$settings){
            if(str_starts_with($slug,'pharmacy.dispensing.')&&!($settings?->has_medication_dispensing??false)) return false;
            return array_key_exists($slug,$overrides)?(bool)$overrides[$slug]:in_array($slug,$default,true);
        };
        $choices=[];
        foreach(self::catalog() as $key=>$page){
            if(self::eligible($key,$page,$role->slug,(int)$unit->id,$allows,$settings)) $choices[$key]=$page[0];
        }
        return $choices;
    }

    public static function destinations(User $user): array
    {
        $work=WorkContext::current($user);
        if(!$work||!$user->active) return [];
        $settings=$work->unit_id&&Schema::hasTable('unit_settings')?DB::table('unit_settings')->where('unit_id',$work->unit_id)->first():null;
        $memo=[];
        $allows=function($slug)use($user,&$memo){return $memo[$slug]??= $user->hasPermission($slug);};
        $pages=self::catalog();
        if(PharmacyAccess::isRole($work->slug)){
            // Mantém o fluxo farmacêutico: medicamentos, cadastros e operações, depois outras telas.
            $pages=array_filter($pages,fn($k)=>str_starts_with($k,'pharmacy-'),ARRAY_FILTER_USE_KEY)
                +$pages;
        }
        $choices=[];
        foreach($pages as $key=>$page){
            if(!self::eligible($key,$page,$work->slug,$work->unit_id,$allows,$settings)) continue;
            if($key==='unit-settings'&&!UnitSettingsAccess::canOpen($user)) continue;
            // As guardas farmacêuticas também conferem módulo, unidade e dispensação.
            if(str_starts_with($key,'pharmacy-')){
                if(!PharmacyAccess::allows($user,'pharmacy.view')) continue;
                if($key==='pharmacy-medications'&&!isset(PharmacyNavigation::navigation($user)['medications'])) continue;
                if(str_starts_with($key,'pharmacy-catalog-')&&empty(PharmacyNavigation::navigation($user)['catalog'])) continue;
                if(str_starts_with($key,'pharmacy-op-')&&!isset(PharmacyOperations::visible($user)[$page[5]['section']])) continue;
            }
            $params=$page[5];
            if($key==='assets')$params=['unit'=>$work->unit_id];
            if($key==='roles'&&$work->unit_id&&RolePermissionAccess::units($user)->whereKey($work->unit_id)->exists())
                $params=['unit_id'=>$work->unit_id,'network_id'=>$work->network_id];
            $choices[$key]=['label'=>$page[0],'route'=>$page[1],'params'=>$params];
        }
        return $choices;
    }

    public static function redirect(User $user): RedirectResponse
    {
        $choices=self::destinations($user);
        $work=WorkContext::current($user);
        $preferred=$work?self::configured($work->role_id,$work->unit_id):null;
        $page=$choices[$preferred??'']??reset($choices);
        return $page?redirect()->route($page['route'],$page['params']):redirect()->route('context.index');
    }
}
