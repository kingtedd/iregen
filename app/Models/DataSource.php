<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\Crypt;

class DataSource extends Model
{
    use SoftDeletes, HasUuids;

    protected $fillable = [
        'tenant_id', 'name', 'type', 'config',
        'is_active', 'last_tested_at', 'last_test_ok',
        'last_test_message', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active'      => 'boolean',
            'last_test_ok'   => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public function setConfigAttribute(mixed $value): void
    {
        $encoded = is_array($value) ? json_encode($value) : $value;
        $this->attributes['config'] = Crypt::encryptString($encoded);
    }

    public function getConfigAttribute(mixed $value): array
    {
        if (empty($value)) return [];
        try {
            return json_decode(Crypt::decryptString($value), true) ?? [];
        } catch (\Exception) {
            return [];
        }
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function apiDefinitions()
    {
        return $this->hasMany(ApiDefinition::class);
    }
}
