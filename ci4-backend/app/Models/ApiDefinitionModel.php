<?php

namespace App\Models;

use App\Libraries\LaravelCryptCompat;
use CodeIgniter\Model;

class ApiDefinitionModel extends Model
{
    protected $table = 'api_definitions';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id',
        'tenant_id',
        'data_source_id',
        'name',
        'endpoint',
        'method',
        'parameters',
        'headers',
        'auth_type',
        'auth_config',
        'request_template',
        'variables',
        'description',
        'is_active',
        'created_by',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function encodeAuthConfig(mixed $value): ?string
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
     * @return array<string, mixed>|null
     */
    public function decodeAuthConfig(mixed $value): ?array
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

        $decrypted = $this->decrypt($value);
        if ($decrypted !== null) {
            $decoded = json_decode($decrypted, true);
            return is_array($decoded) ? $decoded : null;
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : null;
    }

    public function normalizeRow(?array $row, bool $includeAuthConfig = true): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $row['is_active'] = (bool) ($row['is_active'] ?? false);
        $row['parameters'] = $this->decodeJson($row['parameters'] ?? null, []);
        $row['headers'] = $this->decodeJson($row['headers'] ?? null, []);
        $row['request_template'] = $this->decodeJson($row['request_template'] ?? null, null);
        $row['variables'] = $this->decodeJson($row['variables'] ?? null, []);

        if ($includeAuthConfig) {
            $row['auth_config'] = $this->decodeAuthConfig($row['auth_config'] ?? null);
        } else {
            unset($row['auth_config']);
        }

        return $row;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function normalizeRows(array $rows, bool $includeAuthConfig = true): array
    {
        $result = [];
        foreach ($rows as $row) {
            $normalized = $this->normalizeRow($row, $includeAuthConfig);
            if ($normalized !== null) {
                $result[] = $normalized;
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    public function detectVariables(array $definition): array
    {
        $template = $definition['request_template'] ?? null;
        if (! is_array($template)) {
            return [];
        }

        $json = json_encode($template);
        if (! is_string($json) || $json === '') {
            return [];
        }

        preg_match_all('/\$([a-zA-Z_]\w*)/', $json, $matches);

        $unique = [];
        foreach (($matches[1] ?? []) as $variableName) {
            $unique[] = '$' . $variableName;
        }

        return array_values(array_unique($unique));
    }

    /**
     * @return array<string, mixed>
     */
    public function buildRequest(array $definition, array $parameterValues): array
    {
        $template = $definition['request_template'] ?? null;
        if (! is_array($template)) {
            return [];
        }

        $json = json_encode($template);
        if (! is_string($json) || $json === '') {
            return [];
        }

        foreach ($parameterValues as $name => $value) {
            $key = str_starts_with((string) $name, '$') ? (string) $name : '$' . (string) $name;
            $json = str_replace($key, (string) json_encode($value), $json);
        }

        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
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
