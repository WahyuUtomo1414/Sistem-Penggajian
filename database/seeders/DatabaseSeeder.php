<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BootstrapUserSeeder::class,
            RolePermissionSeeder::class,
            StatusSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(DemoPayrollSeeder::class);
        }
    }
}
