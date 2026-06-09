<?php

namespace App\Models;

use App\Libraries\LaravelCryptCompat;
use CodeIgniter\Model;

class DataSourceModel extends Model
{
    protected $table = 'data_sources';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id',
        'tenant_id',
        'name',
        'type',
        'config',
        'sql_query',
        'is_active',
        'last_tested_at',
        'last_test_ok',
        'last_test_message',
        'created_by',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function encodeConfig(mixed $value): ?string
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

            return $this->encrypt($trimmed);
        }

        if (! is_array($value)) {
            return null;
        }

        return $this->encrypt((string) json_encode($value));
    }

    /**
     * @return array<string, mixed>
     */
    public function decodeConfig(mixed $value): array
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

        $decrypted = $this->decrypt($value);
        if ($decrypted !== null) {
            $decoded = json_decode($decrypted, true);
            return is_array($decoded) ? $decoded : [];
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function normalizeRow(?array $row, bool $includeSensitiveConfig = true): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['is_active'] = (bool) ($row['is_active'] ?? false);
        $row['last_test_ok'] = $row['last_test_ok'] === null ? null : (bool) $row['last_test_ok'];

        $config = $this->decodeConfig($row['config'] ?? null);

        if ($includeSensitiveConfig) {
            $row['config'] = $config;
            return $row;
        }

        if (($row['type'] ?? '') === 'database') {
            $row['config'] = [
                'driver' => $config['driver'] ?? null,
                'host' => $config['host'] ?? null,
                'port' => $config['port'] ?? null,
                'database' => $config['database'] ?? null,
                'username' => $config['username'] ?? null,
            ];

            return $row;
        }

        $row['config'] = [
            'base_url' => $config['base_url'] ?? null,
        ];

        return $row;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function normalizeRows(array $rows, bool $includeSensitiveConfig = true): array
    {
        $result = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeRow($row, $includeSensitiveConfig);
            if ($normalized !== null) {
                $result[] = $normalized;
            }
        }

        return $result;
    }

    private function encrypt(string $json): string
    {
        $crypt = new LaravelCryptCompat();

        try {
            return $crypt->encryptString($json);
        } catch (\Throwable) {
            return $json;
        }
    }

    private function decrypt(string $payload): ?string
    {
        $crypt = new LaravelCryptCompat();

        try {
            return $crypt->decryptString($payload);
        } catch (\Throwable) {
            return null;
        }
    }
}
