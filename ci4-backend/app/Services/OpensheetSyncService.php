<?php

namespace App\Services;

use RuntimeException;

class OpensheetSyncService
{
    /**
     * Fetch sheet data from OpenSheet API.
     *
     * @param string $baseUrl  e.g. https://opensheet.example.com
     * @param string $sheetName
     * @return array{http_code: int, rows: list<array>, headers: list<string>, error: ?string}
     */
    public function fetchSheet(string $baseUrl, string $sheetName): array
    {
        $url = rtrim($baseUrl, '/') . '/' . rawurlencode($sheetName);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);

        $body = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false || $httpCode === 0) {
            return [
                'http_code' => 0,
                'rows'      => [],
                'headers'   => [],
                'error'     => $error ?: 'Connection failed',
            ];
        }

        $decoded = json_decode((string) $body, true);

        if (! is_array($decoded)) {
            return [
                'http_code' => $httpCode,
                'rows'      => [],
                'headers'   => [],
                'error'     => 'Invalid JSON response',
            ];
        }

        // OpenSheet returns array of row objects
        $rows = array_values($decoded);
        $headers = $rows !== [] ? array_keys($rows[0]) : [];

        return [
            'http_code' => $httpCode,
            'rows'      => $rows,
            'headers'   => $headers,
            'error'     => $httpCode >= 400 ? "HTTP {$httpCode}" : null,
        ];
    }

    /**
     * Run a full sync for given sheet names.
     *
     * @param string $baseUrl
     * @param list<string> $sheetNames
     * @return array{run_id: int, success: int, failure: int, results: list<array>}
     */
    public function runSync(string $baseUrl, array $sheetNames): array
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('opensheet_sync_runs')->insert([
            'started_at'            => $now,
            'base_url'              => $baseUrl,
            'requested_sheets_json' => json_encode($sheetNames),
            'success_count'         => 0,
            'failure_count'         => 0,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);

        $runId = (int) $db->insertID();
        $success = 0;
        $failure = 0;
        $results = [];

        foreach ($sheetNames as $sheetName) {
            $fetched = $this->fetchSheet($baseUrl, $sheetName);
            $syncedAt = date('Y-m-d H:i:s');
            $status = ($fetched['error'] === null && $fetched['http_code'] === 200) ? 'success' : 'error';

            if ($status === 'success') {
                $success++;
            } else {
                $failure++;
            }

            // Upsert registry
            $existing = $db->table('opensheet_sheet_registry')
                ->where('sheet_name', $sheetName)
                ->get()
                ->getRowArray();

            $registryData = [
                'sheet_name'     => $sheetName,
                'table_name'     => 'opensheet_' . preg_replace('/[^a-z0-9_]/', '_', strtolower($sheetName)),
                'last_synced_at' => $syncedAt,
                'last_row_count' => count($fetched['rows']),
                'last_http_code' => $fetched['http_code'],
                'last_error'     => $fetched['error'],
                'source_url'     => rtrim($baseUrl, '/') . '/' . rawurlencode($sheetName),
                'updated_at'     => $syncedAt,
            ];

            if ($existing === null) {
                $registryData['created_at'] = $syncedAt;
                $db->table('opensheet_sheet_registry')->insert($registryData);
            } else {
                $db->table('opensheet_sheet_registry')
                    ->where('sheet_name', $sheetName)
                    ->update($registryData);
            }

            // Insert sync log
            $db->table('opensheet_sheet_syncs')->insert([
                'sync_run_id'   => $runId,
                'sheet_name'    => $sheetName,
                'table_name'    => $registryData['table_name'],
                'http_code'     => $fetched['http_code'],
                'status'        => $status,
                'row_count'     => count($fetched['rows']),
                'error_message' => $fetched['error'],
                'synced_at'     => $syncedAt,
                'created_at'    => $syncedAt,
                'updated_at'    => $syncedAt,
            ]);

            $results[] = [
                'sheet_name' => $sheetName,
                'status'     => $status,
                'http_code'  => $fetched['http_code'],
                'row_count'  => count($fetched['rows']),
                'error'      => $fetched['error'],
            ];
        }

        // Update run totals
        $db->table('opensheet_sync_runs')
            ->where('id', $runId)
            ->update([
                'finished_at'   => date('Y-m-d H:i:s'),
                'success_count' => $success,
                'failure_count' => $failure,
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

        return [
            'run_id'  => $runId,
            'success' => $success,
            'failure' => $failure,
            'results' => $results,
        ];
    }
}
