<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'default')->firstOrFail();

        // System permissions
        $permissions = [
            ['name' => 'users.view',    'resource' => 'users',   'description' => 'View users'],
            ['name' => 'users.create',  'resource' => 'users',   'description' => 'Create users'],
            ['name' => 'users.edit',    'resource' => 'users',   'description' => 'Edit users'],
            ['name' => 'users.delete',  'resource' => 'users',   'description' => 'Delete users'],
            ['name' => 'tenants.view',  'resource' => 'tenants', 'description' => 'View tenants'],
            ['name' => 'tenants.edit',  'resource' => 'tenants', 'description' => 'Manage tenants'],
            ['name' => 'menus.view',    'resource' => 'menus',   'description' => 'View menus'],
            ['name' => 'menus.manage',  'resource' => 'menus',   'description' => 'Manage menus'],
            ['name' => 'modules.view',  'resource' => 'modules', 'description' => 'View modules'],
            ['name' => 'modules.manage','resource' => 'modules', 'description' => 'Manage modules'],
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm['name']], $perm);
        }

        // Admin role — all permissions
        $adminRole = Role::firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'admin'],
            ['description' => 'System administrator', 'is_system' => true]
        );
        $adminRole->permissions()->sync(Permission::pluck('id'));

        // Viewer role — read-only permissions
        $viewerRole = Role::firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'viewer'],
            ['description' => 'Read-only access', 'is_system' => true]
        );
        $viewerRole->permissions()->sync(
            Permission::whereIn('name', ['users.view', 'menus.view', 'modules.view'])->pluck('id')
        );
    }
}
