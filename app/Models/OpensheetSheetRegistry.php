<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpensheetSheetRegistry extends Model
{
    protected $table = 'opensheet_sheet_registry';
    protected $primaryKey = 'sheet_name';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'sheet_name',
        'table_name',
        'last_synced_at',
        'last_row_count',
        'last_http_code',
        'last_error',
        'header_signature',
        'source_url',
    ];

    protected function casts(): array
    {
        return [
            'last_synced_at' => 'datetime',
            'last_row_count' => 'integer',
            'last_http_code' => 'integer',
        ];
    }

    public function columns()
    {
        return $this->hasMany(OpensheetSheetColumn::class, 'sheet_name', 'sheet_name');
    }

    public function syncs()
    {
        return $this->hasMany(OpensheetSheetSync::class, 'sheet_name', 'sheet_name');
    }
}
