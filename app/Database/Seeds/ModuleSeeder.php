<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        // Get default tenant
        $tenant = $db->table('tenants')->where('slug', 'default')->get()->getRowArray();
        if (!$tenant) {
            echo "  [error] Tenant 'default' not found. Run TenantSeeder first.\n";
            return;
        }

        $modules = [
            [
                'name'        => 'Zabbix Integration',
                'slug'        => 'zabbix',
                'description' => 'Zabbix API integration for monitoring data',
                'version'     => '1.0.0',
            ],
            [
                'name'        => 'PDF Report',
                'slug'        => 'pdf-report',
                'description' => 'Generate PDF reports from Zabbix data',
                'version'     => '1.0.0',
            ],
            [
                'name'        => 'User Management',
                'slug'        => 'users',
                'description' => 'Manage users and roles',
                'version'     => '1.0.0',
            ],
        ];

        $builder = $db->table('modules');

        foreach ($modules as $module) {
            $existing = $builder->where('tenant_id', $tenant['id'])->where('slug', $module['slug'])->get()->getRowArray();
            
            if ($existing) {
                echo "  [skip] Module '{$module['name']}' already exists.\n";
                continue;
            }

            $builder->insert([
                'id'          => Uuid::v4(),
                'tenant_id'   => $tenant['id'],
                'name'        => $module['name'],
                'slug'        => $module['slug'],
                'description' => $module['description'],
                'version'     => $module['version'],
                'is_active'   => 1,
                'config'      => null,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            echo "  [ok] Module '{$module['name']}' seeded.\n";
        }
    }
}
