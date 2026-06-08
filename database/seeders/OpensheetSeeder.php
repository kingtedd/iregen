<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OpensheetSyncRun;
use App\Models\OpensheetSheetRegistry;
use App\Models\OpensheetSheetColumn;
use App\Models\OpensheetSheetSync;
use Carbon\Carbon;

class OpensheetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample sync run
        $syncRun = OpensheetSyncRun::create([
            'started_at' => Carbon::now()->subHours(2),
            'finished_at' => Carbon::now()->subHours(1, 50),
            'base_url' => 'https://docs.google.com/spreadsheets/d',
            'requested_sheets_json' => json_encode([
                '1a2b3c4d5e6f7g8h9i0j' => ['servers_inventory', 'network_devices'],
                '2b3c4d5e6f7g8h9i0j1k' => ['security_incidents'],
            ]),
            'success_count' => 3,
            'failure_count' => 0,
            'notes' => 'Initial sync run with sample data',
        ]);

        // Sheet 1: Servers Inventory
        $serverSheet = OpensheetSheetRegistry::create([
            'sheet_name' => 'servers_inventory',
            'table_name' => 'servers_inventory_data',
            'last_synced_at' => Carbon::now()->subHours(1, 50),
            'last_row_count' => 45,
            'last_http_code' => 200,
            'last_error' => null,
            'header_signature' => hash('sha256', 'hostname|ip_address|os|location|status|last_check'),
            'source_url' => 'https://docs.google.com/spreadsheets/d/1a2b3c4d5e6f7g8h9i0j/edit#gid=0',
        ]);

        // Columns for servers_inventory
        OpensheetSheetColumn::insert([
            [
                'sheet_name' => 'servers_inventory',
                'ordinal_position' => 1,
                'source_column_name' => 'Hostname',
                'sql_column_name' => 'hostname',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'servers_inventory',
                'ordinal_position' => 2,
                'source_column_name' => 'IP Address',
                'sql_column_name' => 'ip_address',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'servers_inventory',
                'ordinal_position' => 3,
                'source_column_name' => 'Operating System',
                'sql_column_name' => 'os',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'servers_inventory',
                'ordinal_position' => 4,
                'source_column_name' => 'Location',
                'sql_column_name' => 'location',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'servers_inventory',
                'ordinal_position' => 5,
                'source_column_name' => 'Status',
                'sql_column_name' => 'status',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'servers_inventory',
                'ordinal_position' => 6,
                'source_column_name' => 'Last Check',
                'sql_column_name' => 'last_check',
                'is_date_column' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Sheet 2: Network Devices
        $networkSheet = OpensheetSheetRegistry::create([
            'sheet_name' => 'network_devices',
            'table_name' => 'network_devices_data',
            'last_synced_at' => Carbon::now()->subHours(1, 50),
            'last_row_count' => 28,
            'last_http_code' => 200,
            'last_error' => null,
            'header_signature' => hash('sha256', 'device_name|device_type|ip_address|location|model|firmware'),
            'source_url' => 'https://docs.google.com/spreadsheets/d/1a2b3c4d5e6f7g8h9i0j/edit#gid=123456',
        ]);

        // Columns for network_devices
        OpensheetSheetColumn::insert([
            [
                'sheet_name' => 'network_devices',
                'ordinal_position' => 1,
                'source_column_name' => 'Device Name',
                'sql_column_name' => 'device_name',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'network_devices',
                'ordinal_position' => 2,
                'source_column_name' => 'Device Type',
                'sql_column_name' => 'device_type',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'network_devices',
                'ordinal_position' => 3,
                'source_column_name' => 'IP Address',
                'sql_column_name' => 'ip_address',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'network_devices',
                'ordinal_position' => 4,
                'source_column_name' => 'Location',
                'sql_column_name' => 'location',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'network_devices',
                'ordinal_position' => 5,
                'source_column_name' => 'Model',
                'sql_column_name' => 'model',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'network_devices',
                'ordinal_position' => 6,
                'source_column_name' => 'Firmware',
                'sql_column_name' => 'firmware',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Sheet 3: Security Incidents
        $securitySheet = OpensheetSheetRegistry::create([
            'sheet_name' => 'security_incidents',
            'table_name' => 'security_incidents_data',
            'last_synced_at' => Carbon::now()->subHours(1, 50),
            'last_row_count' => 12,
            'last_http_code' => 200,
            'last_error' => null,
            'header_signature' => hash('sha256', 'incident_id|date|severity|type|description|status'),
            'source_url' => 'https://docs.google.com/spreadsheets/d/2b3c4d5e6f7g8h9i0j1k/edit#gid=0',
        ]);

        // Columns for security_incidents
        OpensheetSheetColumn::insert([
            [
                'sheet_name' => 'security_incidents',
                'ordinal_position' => 1,
                'source_column_name' => 'Incident ID',
                'sql_column_name' => 'incident_id',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'security_incidents',
                'ordinal_position' => 2,
                'source_column_name' => 'Date',
                'sql_column_name' => 'date',
                'is_date_column' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'security_incidents',
                'ordinal_position' => 3,
                'source_column_name' => 'Severity',
                'sql_column_name' => 'severity',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'security_incidents',
                'ordinal_position' => 4,
                'source_column_name' => 'Incident Type',
                'sql_column_name' => 'type',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'security_incidents',
                'ordinal_position' => 5,
                'source_column_name' => 'Description',
                'sql_column_name' => 'description',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sheet_name' => 'security_incidents',
                'ordinal_position' => 6,
                'source_column_name' => 'Status',
                'sql_column_name' => 'status',
                'is_date_column' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Create sync records for tracking
        OpensheetSheetSync::insert([
            [
                'sync_run_id' => $syncRun->id,
                'sheet_name' => 'servers_inventory',
                'table_name' => 'servers_inventory_data',
                'http_code' => 200,
                'status' => 'success',
                'row_count' => 45,
                'error_message' => null,
                'synced_at' => Carbon::now()->subHours(1, 50),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sync_run_id' => $syncRun->id,
                'sheet_name' => 'network_devices',
                'table_name' => 'network_devices_data',
                'http_code' => 200,
                'status' => 'success',
                'row_count' => 28,
                'error_message' => null,
                'synced_at' => Carbon::now()->subHours(1, 50),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'sync_run_id' => $syncRun->id,
                'sheet_name' => 'security_incidents',
                'table_name' => 'security_incidents_data',
                'http_code' => 200,
                'status' => 'success',
                'row_count' => 12,
                'error_message' => null,
                'synced_at' => Carbon::now()->subHours(1, 50),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->command->info('OpenSheet tables seeded successfully!');
        $this->command->info('  - Sync runs: 1');
        $this->command->info('  - Sheet registries: 3 (servers_inventory, network_devices, security_incidents)');
        $this->command->info('  - Sheet columns: 18 total');
        $this->command->info('  - Sheet syncs: 3 successful syncs');
    }
}
