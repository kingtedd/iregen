<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'default')->firstOrFail();

        $modules = [
            ['name' => 'Zabbix Integration', 'slug' => 'zabbix',    'description' => 'Zabbix API integration for monitoring data', 'version' => '1.0.0'],
            ['name' => 'PDF Report',         'slug' => 'pdf-report', 'description' => 'Generate PDF reports from Zabbix data',       'version' => '1.0.0'],
            ['name' => 'User Management',    'slug' => 'users',      'description' => 'Manage users and roles',                      'version' => '1.0.0'],
        ];

        foreach ($modules as $module) {
            Module::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $module['slug']],
                array_merge($module, [
                    'tenant_id' => $tenant->id,
                    'is_active' => true,
                ])
            );
        }
    }
}
