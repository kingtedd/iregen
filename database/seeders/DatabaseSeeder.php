<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TenantSeeder::class,
            RolePermissionSeeder::class,
            AdminUserSeeder::class,
            MenuSeeder::class,
            ModuleSeeder::class,
            NotificationSeeder::class,
            DataSourceSeeder::class,
            ApiDefinitionSeeder::class,
            OpensheetSeeder::class,
        ]);
    }
}
