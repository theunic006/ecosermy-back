<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            AreaSeeder::class,
            CargoSeeder::class,
            TurnoSeeder::class,
            AfpSeeder::class,
            ConceptoSeeder::class,
            ConfiguracionSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
