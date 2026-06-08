<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class DataManipulation extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'name', 'description',
        'api_definition_id', 'transformation_rules',
        'is_active', 'created_by',
    ];

    protected $casts = [
        'transformation_rules' => 'array',
        'is_active' => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function apiDefinition()
    {
        return $this->belongsTo(ApiDefinition::class);
    }
}
