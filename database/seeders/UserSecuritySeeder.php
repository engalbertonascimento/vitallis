<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class UserSecuritySeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::updateOrCreate(
            ['slug' => 'users.password.reset'],
            ['name' => 'Redefinir senha de usuário']
        );
        Role::where('slug', 'vitallis-admin')->firstOrFail()
            ->permissions()->syncWithoutDetaching([$permission->id]);
    }
}
