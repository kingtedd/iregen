<?php

namespace App\Models;

use CodeIgniter\Model;

class DataSourceVariableModel extends Model
{
    protected $table = 'data_source_variables';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id',
        'data_source_id',
        'name',
        'sql_query',
        'last_result',
        'last_executed_at',
        'is_active',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function encodeLastResult(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return null;
            }

            json_decode($trimmed, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return null;
            }

            return $trimmed;
        }

        if (! is_array($value)) {
            return null;
        }

        return json_encode($value);
    }

    public function decodeLastResult(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : null;
    }

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['is_active'] = (bool) ($row['is_active'] ?? false);
        $row['last_result'] = $this->decodeLastResult($row['last_result'] ?? null);

        return $row;
    }

    public function normalizeRows(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            $normalized = $this->normalizeRow($row);
            if ($normalized !== null) {
                $result[] = $normalized;
            }
        }

        return $result;
    }
}
