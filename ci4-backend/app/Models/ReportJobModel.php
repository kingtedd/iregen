<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportJobModel extends Model
{
    protected $table = 'report_jobs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id',
        'tenant_id',
        'report_template_id',
        'name',
        'status',
        'file_path',
        'error_message',
        'parameters',
        'created_by',
        'started_at',
        'completed_at',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['parameters'] = $this->decodeJson($row['parameters'] ?? null, []);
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

    public function encodeParameters(mixed $value): string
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

    private function decodeJson(mixed $value, mixed $default = []): mixed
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
