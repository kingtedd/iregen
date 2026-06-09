<?php

namespace App\Models;

use CodeIgniter\Model;

class SystemSettingModel extends Model
{
    protected $table = 'system_settings';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = [
        'tenant_id',
        'group',
        'key',
        'value',
    ];

    /**
     * Get a single setting value by group and key.
     */
    public function getSetting(?int $tenantId, string $group, string $key, mixed $default = null): mixed
    {
        $builder = $this->where('group', $group)->where('key', $key);

        if ($tenantId !== null) {
            $builder = $builder->where('tenant_id', $tenantId);
        } else {
            $builder = $builder->where('tenant_id', null);
        }

        $row = $builder->first();

        return $row ? $row['value'] : $default;
    }

    /**
     * Get all settings for a group as key => value pairs.
     */
    public function getGroup(?int $tenantId, string $group): array
    {
        $builder = $this->where('group', $group);

        if ($tenantId !== null) {
            $builder = $builder->where('tenant_id', $tenantId);
        } else {
            $builder = $builder->where('tenant_id', null);
        }

        $rows = $builder->findAll();
        $result = [];

        foreach ($rows as $row) {
            $result[$row['key']] = $row['value'];
        }

        return $result;
    }

    /**
     * Set a single setting value (upsert).
     */
    public function setSetting(?int $tenantId, string $group, string $key, ?string $value): void
    {
        $existing = $this->where('group', $group)
            ->where('key', $key)
            ->where($tenantId !== null ? 'tenant_id' : 'tenant_id IS NULL', $tenantId ?? null)
            ->first();

        if ($existing) {
            $this->update($existing['id'], ['value' => $value]);
        } else {
            $this->insert([
                'tenant_id' => $tenantId,
                'group' => $group,
                'key' => $key,
                'value' => $value,
            ]);
        }
    }

    /**
     * Set multiple settings at once for a group.
     */
    public function setGroup(?int $tenantId, string $group, array $settings): void
    {
        foreach ($settings as $key => $value) {
            $this->setSetting($tenantId, $group, $key, $value);
        }
    }
}
