<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\Crypt;

class ApiDefinition extends Model
{
    use SoftDeletes, HasUuids;

    protected $fillable = [
        'tenant_id', 'data_source_id', 'name', 'endpoint',
        'method', 'parameters', 'headers',
        'auth_type', 'auth_config', 'is_active', 'created_by',
        'request_template', 'variables', 'description',
    ];

    protected function casts(): array
    {
        return [
            'parameters'        => 'array',
            'headers'           => 'array',
            'request_template'  => 'array',
            'variables'         => 'array',
            'is_active'         => 'boolean',
        ];
    }

    public function setAuthConfigAttribute(mixed $value): void
    {
        if (empty($value)) {
            $this->attributes['auth_config'] = null;
            return;
        }
        $encoded = is_array($value) ? json_encode($value) : $value;
        $this->attributes['auth_config'] = Crypt::encryptString($encoded);
    }

    public function getAuthConfigAttribute(mixed $value): ?array
    {
        if (empty($value)) return null;
        try {
            return json_decode(Crypt::decryptString($value), true) ?? null;
        } catch (\Exception) {
            return null;
        }
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function dataSource()
    {
        return $this->belongsTo(DataSource::class);
    }

    /**
     * Detect variables in template (pattern: $variableName)
     */
    public function detectVariables(): array
    {
        if (!$this->request_template) {
            return [];
        }

        $json = json_encode($this->request_template);
        preg_match_all('/\$([a-zA-Z_]\w*)/', $json, $matches);
        
        $detected = [];
        foreach (array_unique($matches[1] ?? []) as $varName) {
            $detected[] = '$' . $varName;
        }
        
        return $detected;
    }

    /**
     * Build request with variable substitution
     */
    public function buildRequest(array $parameterValues): array
    {
        $template = $this->request_template;
        if (!$template) {
            return [];
        }

        $json = json_encode($template);

        // Substitute each variable
        foreach ($parameterValues as $varName => $value) {
            // Ensure variable name starts with $
            $key = strpos($varName, '$') === 0 ? $varName : '$' . $varName;
            
            // Replace with JSON-encoded value
            $json = str_replace($key, json_encode($value), $json);
        }

        return json_decode($json, true) ?? [];
    }
}
