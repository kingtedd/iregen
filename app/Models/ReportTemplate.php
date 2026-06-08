<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReportTemplate extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'name', 'description', 'page_size', 'orientation',
        'cover_page', 'header_config', 'footer_config', 'content_blocks',
        'include_toc', 'is_active', 'created_by',
    ];

    protected $casts = [
        'cover_page'     => 'array',
        'header_config'  => 'array',
        'footer_config'  => 'array',
        'content_blocks' => 'array',
        'include_toc'    => 'boolean',
        'is_active'      => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function reportJobs()
    {
        return $this->hasMany(ReportJob::class);
    }
}
