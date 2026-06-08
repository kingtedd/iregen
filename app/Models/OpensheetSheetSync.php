<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpensheetSheetSync extends Model
{
    protected $table = 'opensheet_sheet_syncs';
    protected $fillable = [
        'sync_run_id',
        'sheet_name',
        'table_name',
        'http_code',
        'status',
        'row_count',
        'error_message',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'http_code' => 'integer',
            'row_count' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    public function syncRun()
    {
        return $this->belongsTo(OpensheetSyncRun::class, 'sync_run_id');
    }

    public function registry()
    {
        return $this->belongsTo(OpensheetSheetRegistry::class, 'sheet_name', 'sheet_name');
    }
}
