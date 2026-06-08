<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class TableView extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'name', 'description',
        'source_type', 'source_id',
        'columns', 'styling', 'default_filters',
        'created_by',
    ];

    protected $casts = [
        'columns'         => 'array',
        'styling'         => 'array',
        'default_filters' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
