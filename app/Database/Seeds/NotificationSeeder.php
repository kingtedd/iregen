<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class NotificationSeeder extends Seeder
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

        // Get users (limit 2)
        $users = $db->table('users')->where('tenant_id', $tenant['id'])->limit(2)->get()->getResultArray();
        
        if (empty($users)) {
            echo "  [error] No users found. Run AdminUserSeeder first.\n";
            return;
        }

        $builder = $db->table('notifications');

        foreach ($users as $user) {
            // Notification 1: Welcome
            $builder->insert([
                'id'            => Uuid::v4(),
                'tenant_id'     => $tenant['id'],
                'user_id'       => $user['id'],
                'type'          => 'in_app',
                'title'         => 'Welcome!',
                'message'       => 'Your account has been created successfully.',
                'data'          => json_encode([]),
                'sent_at'       => $now,
                'read_at'       => null,
                'error_message' => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            // Notification 2: Report Ready (already read)
            $builder->insert([
                'id'            => Uuid::v4(),
                'tenant_id'     => $tenant['id'],
                'user_id'       => $user['id'],
                'type'          => 'in_app',
                'title'         => 'Report Ready',
                'message'       => 'Your monthly sales report is ready for download.',
                'data'          => json_encode(['report_id' => '550e8400-e29b-41d4-a716-446655440000']),
                'sent_at'       => $now,
                'read_at'       => date('Y-m-d H:i:s', strtotime('-5 minutes')),
                'error_message' => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            // Notification 3: System Update
            $builder->insert([
                'id'            => Uuid::v4(),
                'tenant_id'     => $tenant['id'],
                'user_id'       => $user['id'],
                'type'          => 'both',
                'title'         => 'System Update',
                'message'       => 'iRegen has been updated to version 3.1.0',
                'data'          => json_encode([]),
                'sent_at'       => $now,
                'read_at'       => null,
                'error_message' => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        echo "  [ok] Notifications seeded for " . count($users) . " user(s).\n";
    }
}
