<?php

namespace App\Models;

use CodeIgniter\Model;

class OpensheetSheetRegistryModel extends Model
{
    protected $table = 'opensheet_sheet_registry';
    protected $primaryKey = 'sheet_name';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'sheet_name',
        'table_name',
        'last_synced_at',
        'last_row_count',
        'last_http_code',
        'last_error',
        'header_signature',
        'source_url',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['last_row_count'] = (int) ($row['last_row_count'] ?? 0);
        $row['last_http_code'] = (int) ($row['last_http_code'] ?? 0);
        return $row;
    }

    public function normalizeRows(array $rows): array
    {
        return array_values(array_filter(array_map([$this, 'normalizeRow'], $rows)));
    }
}
