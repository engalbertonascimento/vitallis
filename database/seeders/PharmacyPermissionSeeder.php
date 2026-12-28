<?php
namespace Database\Seeders;

use App\Services\PharmacyAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class PharmacyPermissionSeeder extends Seeder
{
    public static function definitions(): array
    {
        $items = [
            'view' => 'Acessar o painel da farmácia',
            'medications.view' => 'Consultar medicamentos',
            'medications.draft' => 'Preparar cadastro de medicamentos para validação',
            'medications.manage' => 'Configurar e validar medicamentos',
            'catalog.view' => 'Consultar cadastros auxiliares farmacêuticos',
            'catalog.technical.manage' => 'Configurar princípios ativos, classes, vias, frequências e unidades de medida',
            'manufacturers.manage' => 'Cadastrar fabricantes',
            'manufacturers.validate' => 'Validar fabricantes tecnicamente',
            'prescribing.configure' => 'Configurar parâmetros de prescrição',
            'safety.configure' => 'Configurar interações, contraindicações e alertas',
            'controlled.support' => 'Apoiar controle de medicamentos especiais sob supervisão',
            'controlled.manage' => 'Gerenciar controle técnico de medicamentos especiais',
            'stock.view' => 'Consultar estoque farmacêutico',
            'stock.parameters.manage' => 'Definir parâmetros de reposição de estoque',
            'stock.parameters.propose' => 'Propor parâmetros de estoque',
            'entries.create' => 'Registrar entrada de medicamentos',
            'entries.validate' => 'Conferir tecnicamente recebimentos',
            'movements.view' => 'Consultar movimentações farmacêuticas',
            'movements.create' => 'Registrar movimentações de estoque farmacêutico',
            'lots.view' => 'Consultar lotes e validades',
            'lots.manage' => 'Controlar lotes e validades',
            'dispensing.view' => 'Consultar dispensações',
            'dispensing.assist' => 'Apoiar dispensação sob supervisão',
            'dispensing.execute' => 'Validar e realizar dispensação',
            'kits.view' => 'Consultar kits farmacêuticos',
            'kits.assemble' => 'Montar kits farmacêuticos',
            'kits.validate' => 'Validar kits farmacêuticos',
            'inventory.view' => 'Consultar inventários farmacêuticos',
            'inventory.count' => 'Realizar contagem de inventário',
            'inventory.submit' => 'Enviar contagem de inventário para aprovação',
            'inventory.approve' => 'Aprovar inventários farmacêuticos',
            'replenishment.view' => 'Consultar solicitações de reposição',
            'replenishment.request' => 'Solicitar reposição farmacêutica',
            'replenishment.manage' => 'Gerenciar necessidades de reposição',
            'transfers.view' => 'Consultar transferências farmacêuticas',
            'transfers.request' => 'Solicitar transferência farmacêutica',
            'transfers.approve' => 'Aprovar transferências farmacêuticas',
            'adjustments.view' => 'Consultar ajustes de estoque farmacêutico',
            'adjustments.request' => 'Solicitar ajuste de estoque farmacêutico',
            'adjustments.approve' => 'Aprovar ajustes de estoque farmacêutico',
            'purchases.view' => 'Consultar solicitações de compra de medicamentos',
            'purchases.request' => 'Solicitar compra de medicamentos',
            'reports.operational' => 'Consultar relatórios operacionais da farmácia',
            'reports.management' => 'Consultar indicadores gerenciais da farmácia',
        ];
        $result = [];
        foreach ($items as $slug => $name) $result['pharmacy.'.$slug] = $name;
        return $result;
    }

    public static function matrix(): array
    {
        $common = ['view','medications.view','catalog.view','stock.view','movements.view','lots.view',
            'dispensing.view','kits.view','inventory.view','replenishment.view','transfers.view',
            'adjustments.view','reports.operational'];
        $operational = ['movements.create','inventory.count','inventory.submit','replenishment.request',
            'transfers.request','adjustments.request'];
        $roles = [
            'pharmacy-assistant' => array_merge($common,$operational,[
                'medications.draft','manufacturers.manage','controlled.support','entries.create',
                'lots.manage','dispensing.assist','kits.assemble',
            ]),
            'pharmacy-pharmacist' => array_merge($common,$operational,[
                'medications.manage','catalog.technical.manage','manufacturers.validate',
                'prescribing.configure','safety.configure','controlled.manage','entries.validate',
                'lots.manage','dispensing.execute','kits.validate','stock.parameters.propose',
                'reports.management',
            ]),
            'pharmacy-manager' => array_merge($common,[
                'purchases.view','purchases.request','replenishment.manage','stock.parameters.manage',
                'transfers.approve','adjustments.approve','inventory.approve','reports.management',
            ]),
        ];
        foreach ($roles as &$list) {
            $list = array_merge(['dashboard.view'],array_map(fn($slug) => 'pharmacy.'.$slug,$list));
        }
        unset($list);
        return $roles;
    }

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::definitions() as $slug => $name) {
                if (!DB::table('permissions')->where('slug',$slug)->exists()) {
                    DB::table('permissions')->insert([
                        'slug'=>$slug,'name'=>$name,
                        'description'=>'Farmácia: permissão para funcionalidade do módulo.',
                        'created_at'=>now(),'updated_at'=>now(),
                    ]);
                }
            }
            foreach (PharmacyAccess::ROLES as $slug=>$name) {
                // Não reativa, não renomeia e não restaura permissões removidas pelo administrador.
                $existing = DB::table('roles')->where('slug',$slug)->first();
                if ($existing) {
                    if (!$existing->system || $existing->scope_type !== 'global'
                        || $existing->network_id !== null || $existing->unit_id !== null)
                        throw new \RuntimeException('Colisão de função: '.$slug);
                    continue;
                }
                $id=DB::table('roles')->insertGetId([
                    'slug'=>$slug,'name'=>$name,'description'=>'Função padrão da Farmácia Vitallis.',
                    'scope_type'=>'global','network_id'=>null,'unit_id'=>null,
                    'system'=>true,'active'=>true,'created_at'=>now(),'updated_at'=>now(),
                ]);
                foreach (self::matrix()[$slug] as $permission) {
                    $permissionId=DB::table('permissions')->where('slug',$permission)->value('id');
                    if (!$permissionId) throw new \RuntimeException('Permissão base ausente: '.$permission);
                    DB::table('permission_role')->insert(['role_id'=>$id,'permission_id'=>$permissionId,
                        'created_at'=>now(),'updated_at'=>now()]);
                }
            }
        });
    }
}
