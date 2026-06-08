<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ReportJob extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'report_template_id', 'name', 'status',
        'file_path', 'error_message', 'parameters',
        'created_by', 'started_at', 'completed_at',
    ];

    protected $casts = [
        'parameters'   => 'array',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function reportTemplate()
    {
        return $this->belongsTo(ReportTemplate::class);
    }
}
