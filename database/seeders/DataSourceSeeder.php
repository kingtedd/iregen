<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DataSource;
use App\Models\Tenant;

class DataSourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenant = Tenant::first();
        if (!$tenant) {
            $this->command->error('No tenant found. Please seed tenants first.');
            return;
        }

        $dataSources = [
            [
                'name' => 'MySQL Production',
                'type' => 'database',
                'config' => [
                    'driver'   => 'mysql',
                    'host'     => '127.0.0.1',
                    'port'     => 3306,
                    'database' => 'iregen_production',
                    'username' => 'root',
                    'password' => '',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'MySQL Staging',
                'type' => 'database',
                'config' => [
                    'driver'   => 'mysql',
                    'host'     => '127.0.0.1',
                    'port'     => 3306,
                    'database' => 'iregen_staging',
                    'username' => 'root',
                    'password' => '',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'PostgreSQL Analytics',
                'type' => 'database',
                'config' => [
                    'driver'   => 'pgsql',
                    'host'     => '127.0.0.1',
                    'port'     => 5432,
                    'database' => 'analytics_db',
                    'username' => 'postgres',
                    'password' => '',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'SQL Server ERP',
                'type' => 'database',
                'config' => [
                    'driver'   => 'sqlsrv',
                    'host'     => '127.0.0.1',
                    'port'     => 1433,
                    'database' => 'erp_database',
                    'username' => 'sa',
                    'password' => '',
                ],
                'is_active' => false,
            ],
            [
                'name' => 'SQLite Local Cache',
                'type' => 'database',
                'config' => [
                    'driver'   => 'sqlite',
                    'host'     => '',
                    'port'     => null,
                    'database' => '/storage/app/cache/local.sqlite',
                    'username' => '',
                    'password' => '',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($dataSources as $source) {
            DataSource::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $source['name']],
                $source
            );
        }

        $this->command->info('Data Sources seeded successfully!');
    }
}
