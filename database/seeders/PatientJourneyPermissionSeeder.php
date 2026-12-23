<?php
namespace Database\Seeders;
use App\Models\Permission;
use Illuminate\Database\Seeder;
class PatientJourneyPermissionSeeder extends Seeder {
    public function run(): void {
        foreach (['network'=>'Consultar jornada em unidades autorizadas da rede', 'networks'=>'Consultar jornada em outras redes autorizadas'] as $key=>$name) {
            Permission::updateOrCreate(['slug'=>"medical_records.journey.$key"],['name'=>$name]);
        }
        if (app()->environment('local')) {
            $role = \App\Models\Role::whereSlug('demo-v1-medico')->first();
            if ($role) {
                $role->permissions()->syncWithoutDetaching(Permission::whereIn('slug', ['patients.view', 'medical_records.view', 'medical_records.encounters.view'])->pluck('id')->all());
            }
        }
    }
}
