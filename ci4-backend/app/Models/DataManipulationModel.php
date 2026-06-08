<?php

namespace App\Models;

use CodeIgniter\Model;

class DataManipulationModel extends Model
{
    protected $table = 'data_manipulations';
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
        'api_definition_id',
        'transformation_rules',
        'is_active',
        'created_by',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function encodeTransformationRules(mixed $value): ?string
    {
        if ($value === null) {
            return json_encode([]);
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return json_encode([]);
            }

            json_decode($trimmed, true);
            return json_last_error() === JSON_ERROR_NONE ? $trimmed : json_encode([]);
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        return json_encode([]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function decodeTransformationRules(mixed $value): array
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

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['is_active'] = (bool) ($row['is_active'] ?? false);
        $row['transformation_rules'] = $this->decodeTransformationRules($row['transformation_rules'] ?? null);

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
}
