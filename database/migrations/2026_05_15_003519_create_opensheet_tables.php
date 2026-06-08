<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // OpenSheet Sync Runs - track history of sync operations
        Schema::create('opensheet_sync_runs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->string('base_url', 255);
            $table->longText('requested_sheets_json');
            $table->unsignedInteger('success_count')->default(0);
            $table->unsignedInteger('failure_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('started_at');
        });

        // OpenSheet Sheet Registry - master list of sheets being synced
        Schema::create('opensheet_sheet_registry', function (Blueprint $table) {
            $table->string('sheet_name', 128)->primary();
            $table->string('table_name', 128);
            $table->dateTime('last_synced_at')->nullable();
            $table->unsignedInteger('last_row_count')->default(0);
            $table->integer('last_http_code')->default(0);
            $table->text('last_error')->nullable();
            $table->char('header_signature', 64)->nullable();
            $table->string('source_url', 255)->nullable();
            $table->timestamps();

            $table->index('table_name');
            $table->index('last_synced_at');
        });

        // OpenSheet Sheet Columns - column mapping from Google Sheets to database
        Schema::create('opensheet_sheet_columns', function (Blueprint $table) {
            $table->string('sheet_name', 128);
            $table->unsignedInteger('ordinal_position');
            $table->string('source_column_name', 255);
            $table->string('sql_column_name', 128);
            $table->boolean('is_date_column')->default(false);
            $table->timestamps();

            $table->primary(['sheet_name', 'ordinal_position']);
            $table->unique(['sheet_name', 'source_column_name'], 'uniq_sheet_source_column');
            $table->unique(['sheet_name', 'sql_column_name'], 'uniq_sheet_sql_column');
            $table->foreign('sheet_name')->references('sheet_name')->on('opensheet_sheet_registry')->cascadeOnDelete();
        });

        // OpenSheet Sheet Syncs - detailed sync operation log
        Schema::create('opensheet_sheet_syncs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('sync_run_id');
            $table->string('sheet_name', 128);
            $table->string('table_name', 128);
            $table->integer('http_code')->default(0);
            $table->enum('status', ['success', 'error']);
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error_message')->nullable();
            $table->dateTime('synced_at');
            $table->timestamps();

            $table->index(['sync_run_id', 'sheet_name'], 'idx_sync_run_sheet');
            $table->foreign('sync_run_id')->references('id')->on('opensheet_sync_runs')->cascadeOnDelete();
            $table->foreign('sheet_name')->references('sheet_name')->on('opensheet_sheet_registry')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opensheet_sheet_syncs');
        Schema::dropIfExists('opensheet_sheet_columns');
        Schema::dropIfExists('opensheet_sheet_registry');
        Schema::dropIfExists('opensheet_sync_runs');
    }
};
