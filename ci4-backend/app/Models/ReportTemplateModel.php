<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportTemplateModel extends Model
{
    protected $table = 'report_templates';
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
        'page_size',
        'orientation',
        'cover_page',
        'header_config',
        'footer_config',
        'content_blocks',
        'reportbro_template',
        'include_toc',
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

        $row['cover_page'] = $this->decodeJson($row['cover_page'] ?? null, []);
        $row['header_config'] = $this->decodeJson($row['header_config'] ?? null, []);
        $row['footer_config'] = $this->decodeJson($row['footer_config'] ?? null, []);
        $row['content_blocks'] = $this->decodeJson($row['content_blocks'] ?? null, []);
        $row['reportbro_template'] = $this->decodeJson($row['reportbro_template'] ?? null, null);
        $row['include_toc'] = (bool) ($row['include_toc'] ?? false);
        $row['is_active'] = (bool) ($row['is_active'] ?? false);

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

    public function encodeJsonValue(mixed $value): string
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
