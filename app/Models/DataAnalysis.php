<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class DataAnalysis extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'name', 'description',
        'source_type', 'source_id',
        'filters', 'aggregations', 'group_by', 'order_by',
        'is_active', 'created_by',
    ];

    protected $casts = [
        'filters'      => 'array',
        'aggregations' => 'array',
        'group_by'     => 'array',
        'order_by'     => 'array',
        'is_active'    => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
