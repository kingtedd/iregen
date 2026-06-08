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
        Schema::create('flow_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('flow_key', 120)->index();
            $table->string('status', 30)->default('queued')->index();
            $table->json('input_payload')->nullable();
            $table->json('summary_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'flow_key', 'status']);
        });

        Schema::create('flow_run_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('run_id')->index();
            $table->uuid('tenant_id')->index();
            $table->string('snapshot_key', 120)->index();
            $table->string('item_ref', 191)->nullable()->index();
            $table->longText('payload');
            $table->unsignedInteger('row_count')->default(0);
            $table->timestamps();

            $table->index(['run_id', 'snapshot_key']);
            $table->index(['run_id', 'snapshot_key', 'item_ref']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flow_run_snapshots');
        Schema::dropIfExists('flow_runs');
    }
};
