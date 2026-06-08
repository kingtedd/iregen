<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpensheetSyncRun extends Model
{
    protected $table = 'opensheet_sync_runs';
    protected $fillable = [
        'started_at',
        'finished_at',
        'base_url',
        'requested_sheets_json',
        'success_count',
        'failure_count',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'requested_sheets_json' => 'json',
        ];
    }

    public function sheetSyncs()
    {
        return $this->hasMany(OpensheetSheetSync::class, 'sync_run_id');
    }
}
