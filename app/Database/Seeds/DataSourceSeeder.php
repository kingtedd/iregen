<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class DataSourceSeeder extends Seeder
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

        $dataSources = [
            [
                'name'      => 'MySQL Production',
                'type'      => 'database',
                'config'    => json_encode([
                    'driver'   => 'mysql',
                    'host'     => '127.0.0.1',
                    'port'     => 3306,
                    'database' => 'iregen_production',
                    'username' => 'root',
                    'password' => '',
                ]),
                'is_active' => 1,
            ],
            [
                'name'      => 'MySQL Staging',
                'type'      => 'database',
                'config'    => json_encode([
                    'driver'   => 'mysql',
                    'host'     => '127.0.0.1',
                    'port'     => 3306,
                    'database' => 'iregen_staging',
                    'username' => 'root',
                    'password' => '',
                ]),
                'is_active' => 1,
            ],
            [
                'name'      => 'PostgreSQL Analytics',
                'type'      => 'database',
                'config'    => json_encode([
                    'driver'   => 'pgsql',
                    'host'     => '127.0.0.1',
                    'port'     => 5432,
                    'database' => 'analytics_db',
                    'username' => 'postgres',
                    'password' => '',
                ]),
                'is_active' => 1,
            ],
            [
                'name'      => 'SQL Server ERP',
                'type'      => 'database',
                'config'    => json_encode([
                    'driver'   => 'sqlsrv',
                    'host'     => '127.0.0.1',
                    'port'     => 1433,
                    'database' => 'erp_database',
                    'username' => 'sa',
                    'password' => '',
                ]),
                'is_active' => 0,
            ],
            [
                'name'      => 'SQLite Local Cache',
                'type'      => 'database',
                'config'    => json_encode([
                    'driver'   => 'sqlite',
                    'host'     => '',
                    'port'     => null,
                    'database' => '/storage/app/cache/local.sqlite',
                    'username' => '',
                    'password' => '',
                ]),
                'is_active' => 1,
            ],
            // Additional data sources referenced by ApiDefinitionSeeder
            [
                'name'      => 'Zabbix Production',
                'type'      => 'api',
                'config'    => json_encode([
                    'base_url' => 'https://zabbix.example.com/api_jsonrpc.php',
                    'auth_type' => 'none',
                ]),
                'is_active' => 1,
            ],
            [
                'name'      => 'Elasticsearch/Wazuh',
                'type'      => 'api',
                'config'    => json_encode([
                    'base_url'  => 'https://elasticsearch.example.com:9200',
                    'auth_type' => 'basic',
                    'username'  => 'elastic',
                    'password'  => '',
                ]),
                'is_active' => 1,
            ],
            [
                'name'      => 'FortiGate Firewall',
                'type'      => 'api',
                'config'    => json_encode([
                    'base_url'  => 'https://fortigate.example.com/api/v2',
                    'auth_type' => 'api_key',
                    'api_token' => '',
                ]),
                'is_active' => 1,
            ],
        ];

        $builder = $db->table('data_sources');

        foreach ($dataSources as $source) {
            $existing = $builder->where('tenant_id', $tenant['id'])->where('name', $source['name'])->get()->getRowArray();

            if ($existing) {
                echo "  [skip] DataSource '{$source['name']}' already exists.\n";
                continue;
            }

            $builder->insert([
                'id'                => Uuid::v4(),
                'tenant_id'         => $tenant['id'],
                'name'              => $source['name'],
                'type'              => $source['type'],
                'config'            => $source['config'],
                'sql_query'         => null,
                'is_active'         => $source['is_active'],
                'last_tested_at'    => null,
                'last_test_ok'      => null,
                'last_test_message' => null,
                'created_by'        => null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            echo "  [ok] DataSource '{$source['name']}' seeded.\n";
        }
    }
}
