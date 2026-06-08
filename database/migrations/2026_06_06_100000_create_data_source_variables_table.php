<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_source_variables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('data_source_id')->constrained('data_sources')->cascadeOnDelete();
            $table->string('name');
            $table->text('sql_query');
            $table->json('last_result')->nullable();
            $table->timestamp('last_executed_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['data_source_id', 'name']);
            $table->index('data_source_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_source_variables');
    }
};
