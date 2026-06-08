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
        Schema::create('table_views', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('source_type', ['database', 'api', 'manipulation', 'analysis']);
            $table->uuid('source_id');
            $table->json('columns')->nullable()->comment('Array of {key, label, type, sortable, width}');
            $table->json('styling')->nullable()->comment('Table styling config {striped, bordered, compact}');
            $table->json('default_filters')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_views');
    }
};
