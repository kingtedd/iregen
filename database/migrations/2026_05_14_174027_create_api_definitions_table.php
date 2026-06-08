<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_definitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->string('name');
            $table->string('endpoint'); // full URL or path template
            $table->enum('method', ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'])->default('GET');
            $table->json('parameters')->nullable();  // JSON Schema for expected params
            $table->json('headers')->nullable();     // static headers
            $table->enum('auth_type', ['none', 'bearer', 'api_key', 'basic'])->default('none');
            $table->text('auth_config')->nullable(); // encrypted JSON
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tenant_id');
            $table->index('data_source_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_definitions');
    }
};
