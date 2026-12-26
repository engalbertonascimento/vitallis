<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSecuritySeeder::class,
            PatientConditionsPermissionSeeder::class,
            PatientJourneyPermissionSeeder::class,
            PatientDocumentPermissionSeeder::class,
            FunctionalPermissionSeeder::class,
        ]);
    }
}