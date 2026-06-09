<?php

namespace App\Models;

use CodeIgniter\Model;

class OpensheetSheetColumnModel extends Model
{
    protected $table = 'opensheet_sheet_columns';
    protected $primaryKey = null;
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'sheet_name',
        'ordinal_position',
        'source_column_name',
        'sql_column_name',
        'is_date_column',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['ordinal_position'] = (int) ($row['ordinal_position'] ?? 0);
        $row['is_date_column'] = (bool) ($row['is_date_column'] ?? false);
        return $row;
    }

    public function normalizeRows(array $rows): array
    {
        return array_values(array_filter(array_map([$this, 'normalizeRow'], $rows)));
    }
}
