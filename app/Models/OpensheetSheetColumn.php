<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpensheetSheetColumn extends Model
{
    protected $table = 'opensheet_sheet_columns';
    public $incrementing = false;
    protected $primaryKey = null;

    protected $fillable = [
        'sheet_name',
        'ordinal_position',
        'source_column_name',
        'sql_column_name',
        'is_date_column',
    ];

    protected function casts(): array
    {
        return [
            'is_date_column' => 'boolean',
            'ordinal_position' => 'integer',
        ];
    }

    public function registry()
    {
        return $this->belongsTo(OpensheetSheetRegistry::class, 'sheet_name', 'sheet_name');
    }
}
