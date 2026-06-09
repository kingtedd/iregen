<?php

namespace App\Models;

use CodeIgniter\Model;

class FlowRunSnapshotModel extends Model
{
    protected $table = 'flow_run_snapshots';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id',
        'run_id',
        'tenant_id',
        'snapshot_key',
        'item_ref',
        'payload',
        'row_count',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['row_count'] = (int) ($row['row_count'] ?? 0);
        $row['payload'] = $this->decodeJson($row['payload'] ?? null, []);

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

    public function encodePayload(mixed $value): string
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '') {
                json_decode($trimmed, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $trimmed;
                }
            }
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        return json_encode([]);
    }

    private function decodeJson(mixed $value, mixed $default = null): mixed
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $default;
        }

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }
}
