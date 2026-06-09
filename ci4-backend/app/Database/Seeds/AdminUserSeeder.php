<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class AdminUserSeeder extends Seeder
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

        // Get admin role
        $adminRole = $db->table('roles')
            ->where('tenant_id', $tenant['id'])
            ->where('name', 'admin')
            ->get()->getRowArray();
        
        if (!$adminRole) {
            echo "  [error] Role 'admin' not found. Run RolePermissionSeeder first.\n";
            return;
        }

        // Create admin user
        $userBuilder = $db->table('users');
        $user = $userBuilder->where('tenant_id', $tenant['id'])->where('email', 'admin@iregen.local')->get()->getRowArray();
        
        if ($user) {
            echo "  [skip] User 'admin@iregen.local' already exists.\n";
        } else {
            $userBuilder->insert([
                'tenant_id'  => $tenant['id'],
                'name'       => 'Administrator',
                'email'      => 'admin@iregen.local',
                'password'   => password_hash('password', PASSWORD_BCRYPT),
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $user = $userBuilder->where('tenant_id', $tenant['id'])->where('email', 'admin@iregen.local')->get()->getRowArray();
            echo "  [ok] User 'admin@iregen.local' seeded.\n";
        }

        // Create user profile
        $profileBuilder = $db->table('user_profiles');
        $existingProfile = $profileBuilder->where('user_id', $user['id'])->get()->getRowArray();
        
        if ($existingProfile) {
            $profileBuilder->where('user_id', $user['id'])->update([
                'full_name'  => 'System Administrator',
                'department' => 'IT',
                'role_id'    => $adminRole['id'],
                'updated_at' => $now,
            ]);
            echo "  [ok] User profile updated.\n";
        } else {
            $profileBuilder->insert([
                'id'         => Uuid::v4(),
                'user_id'    => $user['id'],
                'full_name'  => 'System Administrator',
                'phone'      => null,
                'department' => 'IT',
                'avatar_url' => null,
                'bio'        => null,
                'role_id'    => $adminRole['id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            echo "  [ok] User profile seeded.\n";
        }
    }
}
