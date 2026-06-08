<?php

namespace App\Models;

use CodeIgniter\Model;

class OpensheetSheetSyncModel extends Model
{
    protected $table = 'opensheet_sheet_syncs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'sync_run_id',
        'sheet_name',
        'table_name',
        'http_code',
        'status',
        'row_count',
        'error_message',
        'synced_at',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['sync_run_id'] = (int) ($row['sync_run_id'] ?? 0);
        $row['http_code'] = (int) ($row['http_code'] ?? 0);
        $row['row_count'] = (int) ($row['row_count'] ?? 0);
        return $row;
    }

    public function normalizeRows(array $rows): array
    {
        return array_values(array_filter(array_map([$this, 'normalizeRow'], $rows)));
    }
}
