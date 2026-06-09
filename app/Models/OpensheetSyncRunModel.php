<?php

namespace App\Models;

use CodeIgniter\Model;

class OpensheetSyncRunModel extends Model
{
    protected $table = 'opensheet_sync_runs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'started_at',
        'finished_at',
        'base_url',
        'requested_sheets_json',
        'success_count',
        'failure_count',
        'notes',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['requested_sheets_json'] = $this->decodeJson($row['requested_sheets_json'] ?? null, []);
        $row['success_count'] = (int) ($row['success_count'] ?? 0);
        $row['failure_count'] = (int) ($row['failure_count'] ?? 0);
        return $row;
    }

    public function normalizeRows(array $rows): array
    {
        return array_values(array_filter(array_map([$this, 'normalizeRow'], $rows)));
    }

    private function decodeJson(mixed $value, mixed $default = null): mixed
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }
}
