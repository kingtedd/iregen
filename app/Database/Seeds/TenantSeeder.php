<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $db = \Config\Database::connect();
        $builder = $db->table('tenants');

        // Check if default tenant already exists
        $existing = $builder->where('slug', 'default')->get()->getRowArray();
        if ($existing) {
            echo "  [skip] Tenant 'default' already exists.\n";
            return;
        }

        $now = date('Y-m-d H:i:s');

        $builder->insert([
            'id'         => Uuid::v4(),
            'name'       => 'Default Tenant',
            'slug'       => 'default',
            'domain'     => null,
            'is_active'  => 1,
            'metadata'   => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        echo "  [ok] Tenant 'default' seeded.\n";
    }
}
