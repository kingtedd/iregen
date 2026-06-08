<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'default')->firstOrFail();

        $menus = [
            ['name' => 'Dashboard',    'route' => 'dashboard',    'icon' => 'mdi-view-dashboard', 'order' => 1],
            ['name' => 'Reports',      'route' => 'reports',      'icon' => 'mdi-file-chart',     'order' => 2],
            ['name' => 'Users',        'route' => 'users',        'icon' => 'mdi-account-group',  'order' => 3],
            ['name' => 'Settings',     'route' => 'settings',     'icon' => 'mdi-cog',            'order' => 4],
        ];

        foreach ($menus as $menu) {
            MenuItem::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $menu['name']],
                array_merge($menu, [
                    'tenant_id'  => $tenant->id,
                    'is_visible' => true,
                ])
            );
        }
    }
}
