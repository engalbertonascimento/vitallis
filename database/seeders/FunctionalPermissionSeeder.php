<?php

namespace Database\Seeders;

use App\Services\{FunctionalPermissionCatalog as Catalog,PatientRecordTabs,PharmacyMedication};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Schema};

final class FunctionalPermissionSeeder extends Seeder
{
    // As dez abas já operavam com a permissão geral de consulta. Preserva-se esse
    // acesso como condição adicional, nunca se amplia a autorização técnica.
    private const LEGACY_TABS=['identificacao','configuracoes','composicao','prescricao','seguranca','estoque','fabricantes','associados','fiscal','historico'];
    public static function definitions(): array
    {
        $defs=['assets.view'=>'Consultar bens patrimoniais','assets.create'=>'Cadastrar bens patrimoniais'];
        foreach(PharmacyMedication::TABS as $tab=>$label){
            $defs[Catalog::medicationSlug($tab,'view')]='Consultar aba '.$label;
            if(in_array($tab,PharmacyMedication::EDITABLE_TABS,true))$defs[Catalog::medicationSlug($tab,'edit')]='Autorizar edição da aba '.$label;
        }
        return $defs+PatientRecordTabs::permissions();
    }
    public function run(): void
    {
        DB::transaction(function(){
            $parent=DB::table('permissions')->where('slug','pharmacy.medications.view')->value('id');
            if(!$parent)throw new \RuntimeException('Cadastre as permissões base da Farmácia antes do catálogo funcional.');
            foreach(self::definitions() as $slug=>$name){
                if(DB::table('permissions')->where('slug',$slug)->exists())continue;
                $id=DB::table('permissions')->insertGetId(['slug'=>$slug,'name'=>$name,
                    'description'=>str_starts_with($slug,'pharmacy.')?'Requer também acesso ao módulo, à consulta de medicamentos e às permissões técnicas existentes.':(str_starts_with($slug,'assets.')?'Permissão de Patrimônio já utilizada no controlador.':'Permissão da aba do prontuário. As guardas clínicas e de contexto continuam obrigatórias.'),
                    'created_at'=>now(),'updated_at'=>now()]);
                if(!preg_match('/^pharmacy\.medications\.tabs\.([a-z]+)\.(view|edit)$/',$slug,$m)||!in_array($m[1],self::LEGACY_TABS,true))continue;
                // Espelha somente a condição legada. A guarda antiga continua obrigatória.
                foreach(['permission_role','unit_permission_overrides','user_permission_overrides'] as $table){
                    $clock=Schema::hasColumn($table,'created_at');
                    foreach(DB::table($table)->where('permission_id',$parent)->get() as $row){
                        $data=(array)$row;unset($data['id']);$data['permission_id']=$id;
                        if($clock){$data['created_at']=now();$data['updated_at']=now();}
                        DB::table($table)->insert($data);
                    }
                }
            }
        });
    }
}
