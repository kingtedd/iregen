<?php

namespace App\Models;

use CodeIgniter\Model;

class DataAnalysisModel extends Model
{
    protected $table = 'data_analyses';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id',
        'tenant_id',
        'name',
        'description',
        'source_type',
        'source_id',
        'filters',
        'aggregations',
        'group_by',
        'order_by',
        'is_active',
        'created_by',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['is_active'] = (bool) ($row['is_active'] ?? false);
        $row['filters'] = $this->decodeJsonArray($row['filters'] ?? null);
        $row['aggregations'] = $this->decodeJsonArray($row['aggregations'] ?? null);
        $row['group_by'] = $this->decodeJsonArray($row['group_by'] ?? null);
        $row['order_by'] = $this->decodeJsonArray($row['order_by'] ?? null);

        return $row;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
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

    public function encodeJsonArray(mixed $value): string
    {
        if ($value === null) {
            return json_encode([]);
        }

        if (is_array($value)) {
            return (string) json_encode($value);
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return json_encode([]);
            }

            json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $trimmed;
            }
        }

        return json_encode([]);
    }

    /**
     * @return list<array<string, mixed>>|list<string>|list<int|float|bool|null>
     */
    private function decodeJsonArray(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return [];
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }
}
