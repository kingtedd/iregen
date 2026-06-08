<?php

require 'bootstrap/app.php';

use App\Models\ApiDefinition;
use App\Models\DataSource;
use App\Models\OpensheetSyncRun;
use App\Models\OpensheetSheetRegistry;

echo "=== SEEDED DATA VERIFICATION ===\n\n";
echo "Data Sources: " . DataSource::count() . "\n";
echo "API Definitions: " . ApiDefinition::count() . "\n";
echo "OpenSheet Sync Runs: " . OpensheetSyncRun::count() . "\n";
echo "OpenSheet Sheet Registries: " . OpensheetSheetRegistry::count() . "\n";

echo "\n=== API DEFINITIONS ===\n";
ApiDefinition::all()->each(function($api) {
    echo "  - {$api->name} ({$api->method}) -> {$api->endpoint}\n";
});

echo "\n=== DATA SOURCES ===\n";
DataSource::all()->each(function($ds) {
    echo "  - {$ds->name} ({$ds->type})\n";
});

echo "\n=== OPENSHEET REGISTRIES ===\n";
OpensheetSheetRegistry::all()->each(function($reg) {
    echo "  - {$reg->sheet_name} -> {$reg->table_name} ({$reg->last_row_count} rows)\n";
});

echo "\nVerification complete!\n";
