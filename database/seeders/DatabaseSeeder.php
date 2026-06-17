<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Master seeder — runs all seeders in dependency order.
 *
 * Order matters:
 * 1. Roles & permissions must exist before users can be assigned roles.
 * 2. Polyclinics & specializations must exist before doctors are created.
 * 3. Admin/user seeder comes last, as it references roles + polyclinics.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            PolyclinicAndSpecializationSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}