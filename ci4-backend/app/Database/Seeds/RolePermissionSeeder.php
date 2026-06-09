<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class RolePermissionSeeder extends Seeder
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

        // Define permissions
        $permissions = [
            ['name' => 'users.view',     'resource' => 'users',   'description' => 'View users'],
            ['name' => 'users.create',   'resource' => 'users',   'description' => 'Create users'],
            ['name' => 'users.edit',     'resource' => 'users',   'description' => 'Edit users'],
            ['name' => 'users.delete',   'resource' => 'users',   'description' => 'Delete users'],
            ['name' => 'tenants.view',   'resource' => 'tenants', 'description' => 'View tenants'],
            ['name' => 'tenants.edit',   'resource' => 'tenants', 'description' => 'Manage tenants'],
            ['name' => 'menus.view',     'resource' => 'menus',   'description' => 'View menus'],
            ['name' => 'menus.manage',   'resource' => 'menus',   'description' => 'Manage menus'],
            ['name' => 'modules.view',   'resource' => 'modules', 'description' => 'View modules'],
            ['name' => 'modules.manage', 'resource' => 'modules', 'description' => 'Manage modules'],
        ];

        $permBuilder = $db->table('permissions');
        $permissionIds = [];

        foreach ($permissions as $perm) {
            $row = $permBuilder->where('name', $perm['name'])->get()->getRowArray();
            if ($row) {
                $permissionIds[$perm['name']] = $row['id'];
                echo "  [skip] Permission '{$perm['name']}' already exists.\n";
                continue;
            }

            $id = Uuid::v4();
            $permBuilder->insert([
                'id'          => $id,
                'name'        => $perm['name'],
                'description' => $perm['description'],
                'resource'    => $perm['resource'],
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $permissionIds[$perm['name']] = $id;
            echo "  [ok] Permission '{$perm['name']}' seeded.\n";
        }

        // Create admin role
        $roleBuilder = $db->table('roles');
        $adminRole = $roleBuilder->where('tenant_id', $tenant['id'])->where('name', 'admin')->get()->getRowArray();
        
        if ($adminRole) {
            echo "  [skip] Role 'admin' already exists.\n";
        } else {
            $adminRoleId = Uuid::v4();
            $roleBuilder->insert([
                'id'          => $adminRoleId,
                'tenant_id'   => $tenant['id'],
                'name'        => 'admin',
                'description' => 'System administrator',
                'is_system'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $adminRole = ['id' => $adminRoleId];
            echo "  [ok] Role 'admin' seeded.\n";
        }

        // Create viewer role
        $viewerRole = $roleBuilder->where('tenant_id', $tenant['id'])->where('name', 'viewer')->get()->getRowArray();
        
        if ($viewerRole) {
            echo "  [skip] Role 'viewer' already exists.\n";
        } else {
            $viewerRoleId = Uuid::v4();
            $roleBuilder->insert([
                'id'          => $viewerRoleId,
                'tenant_id'   => $tenant['id'],
                'name'        => 'viewer',
                'description' => 'Read-only access',
                'is_system'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $viewerRole = ['id' => $viewerRoleId];
            echo "  [ok] Role 'viewer' seeded.\n";
        }

        // Assign all permissions to admin role
        $rpBuilder = $db->table('role_has_permissions');
        foreach ($permissionIds as $permId) {
            $exists = $rpBuilder->where('role_id', $adminRole['id'])->where('permission_id', $permId)->get()->getRowArray();
            if (!$exists) {
                $rpBuilder->insert([
                    'role_id'       => $adminRole['id'],
                    'permission_id' => $permId,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
        echo "  [ok] All permissions assigned to 'admin' role.\n";

        // Assign read-only permissions to viewer role
        $viewerPerms = ['users.view', 'menus.view', 'modules.view'];
        foreach ($viewerPerms as $permName) {
            if (!isset($permissionIds[$permName])) continue;
            $exists = $rpBuilder->where('role_id', $viewerRole['id'])->where('permission_id', $permissionIds[$permName])->get()->getRowArray();
            if (!$exists) {
                $rpBuilder->insert([
                    'role_id'       => $viewerRole['id'],
                    'permission_id' => $permissionIds[$permName],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
        echo "  [ok] Read-only permissions assigned to 'viewer' role.\n";
    }
}
