<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientConditionsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $permissions = [];
            foreach (['diagnoses'=>'problemas de saúde', 'allergies'=>'alergias'] as $group => $label) {
                foreach (['view'=>'Consultar', 'create'=>'Registrar', 'update'=>'Atualizar', 'inactivate'=>'Inativar'] as $action => $verb) {
                    $slug = "medical_records.$group.$action";
                    $permissions[$group][$action] = Permission::updateOrCreate(['slug'=>$slug],[
                        'name'=>"$verb $label",
                    ])->id;
                }
            }

            // Concessoes iniciais, sem remover permissoes ou overrides existentes.
            foreach (Role::where('active',true)->get() as $role) {
                $doctor = in_array($role->slug,['doctor','medico'],true)
                    || (app()->environment('local','testing') && $role->slug==='demo-v1-medico');
                $nurse = in_array($role->slug,['nursing','enfermagem'],true)
                    || (app()->environment('local','testing') && $role->slug==='demo-v1-enfermagem');
                if (!$doctor && !$nurse) continue;
                $existing = $role->permissions()->pluck('slug')->all();
                if (!in_array('medical_records.view',$existing,true)) continue;
                $ids = [$permissions['allergies']['view']];
                if ($doctor) $ids[] = $permissions['diagnoses']['view'];
                if (in_array('medical_records.create',$existing,true)) {
                    $ids[] = $permissions['allergies']['create'];
                    if ($doctor) $ids[] = $permissions['diagnoses']['create'];
                }
                if ($doctor && in_array('medical_records.update',$existing,true)) {
                    foreach (['diagnoses','allergies'] as $group) {
                        $ids[] = $permissions[$group]['update'];
                        $ids[] = $permissions[$group]['inactivate'];
                    }
                }
                $role->permissions()->syncWithoutDetaching($ids);
            }
        });
    }
}
