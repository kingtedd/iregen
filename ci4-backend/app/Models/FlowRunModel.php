<?php

namespace App\Models;

use CodeIgniter\Model;

class FlowRunModel extends Model
{
    protected $table = 'flow_runs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id',
        'tenant_id',
        'user_id',
        'flow_key',
        'status',
        'input_payload',
        'summary_payload',
        'error_message',
        'started_at',
        'finished_at',
        'expires_at',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['input_payload'] = $this->decodeJson($row['input_payload'] ?? null, []);
        $row['summary_payload'] = $this->decodeJson($row['summary_payload'] ?? null, []);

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

    public function encodeJson(mixed $value): ?string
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
            return json_last_error() === JSON_ERROR_NONE ? $trimmed : null;
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        return null;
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
