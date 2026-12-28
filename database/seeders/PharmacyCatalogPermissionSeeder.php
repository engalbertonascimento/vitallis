<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
final class PharmacyCatalogPermissionSeeder extends Seeder {
    public function run(): void {
        DB::transaction(function () {
            $slug='pharmacy.suppliers.manage';
            if (DB::table('permissions')->where('slug',$slug)->exists()) return;
            $role=DB::table('roles')->where('slug','pharmacy-manager')->where('system',1)->first();
            if (!$role) throw new \RuntimeException('Função de gestão farmacêutica ausente.');
            $id=DB::table('permissions')->insertGetId(['slug'=>$slug,'name'=>'Gerenciar fornecedores farmacêuticos','description'=>'Cadastrar, editar e inativar fornecedores na rede ativa.','created_at'=>now(),'updated_at'=>now()]);
            DB::table('permission_role')->insert(['role_id'=>$role->id,'permission_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);
        });
    }
}
