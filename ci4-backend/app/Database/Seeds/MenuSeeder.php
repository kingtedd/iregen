<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class MenuSeeder extends Seeder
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

        $menus = [
            ['name' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'mdi-view-dashboard', 'order' => 1],
            ['name' => 'Reports',   'route' => 'reports',   'icon' => 'mdi-file-chart',     'order' => 2],
            ['name' => 'Users',     'route' => 'users',     'icon' => 'mdi-account-group',  'order' => 3],
            ['name' => 'Settings',  'route' => 'settings',  'icon' => 'mdi-cog',            'order' => 4],
        ];

        $builder = $db->table('menu_items');

        foreach ($menus as $menu) {
            $existing = $builder->where('tenant_id', $tenant['id'])->where('name', $menu['name'])->get()->getRowArray();
            
            if ($existing) {
                echo "  [skip] Menu '{$menu['name']}' already exists.\n";
                continue;
            }

            $builder->insert([
                'id'          => Uuid::v4(),
                'tenant_id'   => $tenant['id'],
                'parent_id'   => null,
                'permission_id' => null,
                'name'        => $menu['name'],
                'route'       => $menu['route'],
                'url'         => null,
                'icon'        => $menu['icon'],
                'order'       => $menu['order'],
                'is_visible'  => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            echo "  [ok] Menu '{$menu['name']}' seeded.\n";
        }
    }
}
