<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class OpensheetSeeder extends Seeder
{
    public function run(): void
    {
        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $startedAt = date('Y-m-d H:i:s', strtotime('-2 hours'));
        $finishedAt = date('Y-m-d H:i:s', strtotime('-1 hour -50 minutes'));

        // Create sync run
        $syncRunBuilder = $db->table('opensheet_sync_runs');
        $existingRun = $syncRunBuilder->where('notes', 'Initial sync run with sample data')->get()->getRowArray();
        
        if ($existingRun) {
            echo "  [skip] OpenSheet sync run already exists.\n";
            $syncRunId = $existingRun['id'];
        } else {
            $syncRunBuilder->insert([
                'started_at' => $startedAt,
                'finished_at' => $finishedAt,
                'base_url' => 'https://docs.google.com/spreadsheets/d',
                'requested_sheets_json' => json_encode([
                    '1a2b3c4d5e6f7g8h9i0j' => ['servers_inventory', 'network_devices'],
                    '2b3c4d5e6f7g8h9i0j1k' => ['security_incidents'],
                ]),
                'success_count' => 3,
                'failure_count' => 0,
                'notes' => 'Initial sync run with sample data',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $syncRunId = $db->insertID();
            echo "  [ok] OpenSheet sync run seeded.\n";
        }

        // Create sheet registries
        $registryBuilder = $db->table('opensheet_sheet_registry');
        $sheets = [
            [
                'sheet_name' => 'servers_inventory',
                'table_name' => 'servers_inventory_data',
                'last_synced_at' => $finishedAt,
                'last_row_count' => 45,
                'last_http_code' => 200,
                'last_error' => null,
                'header_signature' => hash('sha256', 'hostname|ip_address|os|location|status|last_check'),
                'source_url' => 'https://docs.google.com/spreadsheets/d/1a2b3c4d5e6f7g8h9i0j/edit#gid=0',
            ],
            [
                'sheet_name' => 'network_devices',
                'table_name' => 'network_devices_data',
                'last_synced_at' => $finishedAt,
                'last_row_count' => 28,
                'last_http_code' => 200,
                'last_error' => null,
                'header_signature' => hash('sha256', 'device_name|device_type|ip_address|location|model|firmware'),
                'source_url' => 'https://docs.google.com/spreadsheets/d/1a2b3c4d5e6f7g8h9i0j/edit#gid=123456',
            ],
            [
                'sheet_name' => 'security_incidents',
                'table_name' => 'security_incidents_data',
                'last_synced_at' => $finishedAt,
                'last_row_count' => 12,
                'last_http_code' => 200,
                'last_error' => null,
                'header_signature' => hash('sha256', 'incident_id|date|severity|type|description|status'),
                'source_url' => 'https://docs.google.com/spreadsheets/d/2b3c4d5e6f7g8h9i0j1k/edit#gid=0',
            ],
        ];

        foreach ($sheets as $sheet) {
            $existing = $registryBuilder->where('sheet_name', $sheet['sheet_name'])->get()->getRowArray();
            if ($existing) {
                echo "  [skip] Sheet registry '{$sheet['sheet_name']}' already exists.\n";
                continue;
            }
            $sheet['created_at'] = $now;
            $sheet['updated_at'] = $now;
            $registryBuilder->insert($sheet);
            echo "  [ok] Sheet registry '{$sheet['sheet_name']}' seeded.\n";
        }

        // Create sheet columns
        $columnBuilder = $db->table('opensheet_sheet_columns');
        $columns = $this->getColumns();

        foreach ($columns as $col) {
            $existing = $columnBuilder
                ->where('sheet_name', $col['sheet_name'])
                ->where('ordinal_position', $col['ordinal_position'])
                ->get()->getRowArray();
            
            if ($existing) {
                continue;
            }
            $col['created_at'] = $now;
            $col['updated_at'] = $now;
            $columnBuilder->insert($col);
        }
        echo "  [ok] " . count($columns) . " sheet columns seeded.\n";

        // Create sheet syncs
        $syncBuilder = $db->table('opensheet_sheet_syncs');
        $syncs = [
            [
                'sync_run_id' => $syncRunId,
                'sheet_name' => 'servers_inventory',
                'table_name' => 'servers_inventory_data',
                'http_code' => 200,
                'status' => 'success',
                'row_count' => 45,
                'error_message' => null,
                'synced_at' => $finishedAt,
            ],
            [
                'sync_run_id' => $syncRunId,
                'sheet_name' => 'network_devices',
                'table_name' => 'network_devices_data',
                'http_code' => 200,
                'status' => 'success',
                'row_count' => 28,
                'error_message' => null,
                'synced_at' => $finishedAt,
            ],
            [
                'sync_run_id' => $syncRunId,
                'sheet_name' => 'security_incidents',
                'table_name' => 'security_incidents_data',
                'http_code' => 200,
                'status' => 'success',
                'row_count' => 12,
                'error_message' => null,
                'synced_at' => $finishedAt,
            ],
        ];

        foreach ($syncs as $sync) {
            $existing = $syncBuilder
                ->where('sync_run_id', $sync['sync_run_id'])
                ->where('sheet_name', $sync['sheet_name'])
                ->get()->getRowArray();
            
            if ($existing) {
                echo "  [skip] Sheet sync '{$sync['sheet_name']}' already exists.\n";
                continue;
            }
            $sync['created_at'] = $now;
            $sync['updated_at'] = $now;
            $syncBuilder->insert($sync);
            echo "  [ok] Sheet sync '{$sync['sheet_name']}' seeded.\n";
        }
    }

    private function getColumns(): array
    {
        return [
            // servers_inventory columns
            ['sheet_name' => 'servers_inventory', 'ordinal_position' => 1, 'source_column_name' => 'Hostname', 'sql_column_name' => 'hostname', 'is_date_column' => 0],
            ['sheet_name' => 'servers_inventory', 'ordinal_position' => 2, 'source_column_name' => 'IP Address', 'sql_column_name' => 'ip_address', 'is_date_column' => 0],
            ['sheet_name' => 'servers_inventory', 'ordinal_position' => 3, 'source_column_name' => 'Operating System', 'sql_column_name' => 'os', 'is_date_column' => 0],
            ['sheet_name' => 'servers_inventory', 'ordinal_position' => 4, 'source_column_name' => 'Location', 'sql_column_name' => 'location', 'is_date_column' => 0],
            ['sheet_name' => 'servers_inventory', 'ordinal_position' => 5, 'source_column_name' => 'Status', 'sql_column_name' => 'status', 'is_date_column' => 0],
            ['sheet_name' => 'servers_inventory', 'ordinal_position' => 6, 'source_column_name' => 'Last Check', 'sql_column_name' => 'last_check', 'is_date_column' => 1],
            
            // network_devices columns
            ['sheet_name' => 'network_devices', 'ordinal_position' => 1, 'source_column_name' => 'Device Name', 'sql_column_name' => 'device_name', 'is_date_column' => 0],
            ['sheet_name' => 'network_devices', 'ordinal_position' => 2, 'source_column_name' => 'Device Type', 'sql_column_name' => 'device_type', 'is_date_column' => 0],
            ['sheet_name' => 'network_devices', 'ordinal_position' => 3, 'source_column_name' => 'IP Address', 'sql_column_name' => 'ip_address', 'is_date_column' => 0],
            ['sheet_name' => 'network_devices', 'ordinal_position' => 4, 'source_column_name' => 'Location', 'sql_column_name' => 'location', 'is_date_column' => 0],
            ['sheet_name' => 'network_devices', 'ordinal_position' => 5, 'source_column_name' => 'Model', 'sql_column_name' => 'model', 'is_date_column' => 0],
            ['sheet_name' => 'network_devices', 'ordinal_position' => 6, 'source_column_name' => 'Firmware', 'sql_column_name' => 'firmware', 'is_date_column' => 0],
            
            // security_incidents columns
            ['sheet_name' => 'security_incidents', 'ordinal_position' => 1, 'source_column_name' => 'Incident ID', 'sql_column_name' => 'incident_id', 'is_date_column' => 0],
            ['sheet_name' => 'security_incidents', 'ordinal_position' => 2, 'source_column_name' => 'Date', 'sql_column_name' => 'date', 'is_date_column' => 1],
            ['sheet_name' => 'security_incidents', 'ordinal_position' => 3, 'source_column_name' => 'Severity', 'sql_column_name' => 'severity', 'is_date_column' => 0],
            ['sheet_name' => 'security_incidents', 'ordinal_position' => 4, 'source_column_name' => 'Incident Type', 'sql_column_name' => 'type', 'is_date_column' => 0],
            ['sheet_name' => 'security_incidents', 'ordinal_position' => 5, 'source_column_name' => 'Description', 'sql_column_name' => 'description', 'is_date_column' => 0],
            ['sheet_name' => 'security_incidents', 'ordinal_position' => 6, 'source_column_name' => 'Status', 'sql_column_name' => 'status', 'is_date_column' => 0],
        ];
    }
}
