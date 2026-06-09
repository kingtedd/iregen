<?php

namespace App\Models;

use CodeIgniter\Model;

class ScheduledJobModel extends Model
{
    protected $table = 'scheduled_jobs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'tenant_id',
        'name',
        'type',
        'cron_expression',
        'config',
        'is_active',
        'last_run_at',
        'next_run_at',
        'last_status',
        'last_error',
        'created_by_user_id',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function normalizeRow(?array $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['config'] = $this->decodeJson($row['config'] ?? null, []);
        $row['is_active'] = (bool) ($row['is_active'] ?? false);
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['tenant_id'] = (int) ($row['tenant_id'] ?? 0);
        $row['created_by_user_id'] = (int) ($row['created_by_user_id'] ?? 0);
        return $row;
    }

    public function normalizeRows(array $rows): array
    {
        return array_values(array_filter(array_map([$this, 'normalizeRow'], $rows)));
    }

    private function decodeJson(mixed $value, mixed $default = null): mixed
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }
}
