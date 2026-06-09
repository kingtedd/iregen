<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Order matters: dependencies first
        $this->call('App\\Database\\Seeds\\TenantSeeder');
        $this->call('App\\Database\\Seeds\\RolePermissionSeeder');
        $this->call('App\\Database\\Seeds\\AdminUserSeeder');
        $this->call('App\\Database\\Seeds\\MenuSeeder');
        $this->call('App\\Database\\Seeds\\ModuleSeeder');
        $this->call('App\\Database\\Seeds\\NotificationSeeder');
        $this->call('App\\Database\\Seeds\\DataSourceSeeder');
        $this->call('App\\Database\\Seeds\\ApiDefinitionSeeder');
        $this->call('App\\Database\\Seeds\\OpensheetSeeder');
    }
}
