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
        Schema::create('report_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('page_size')->default('A4');  // A4, Letter, etc.
            $table->string('orientation')->default('portrait'); // portrait, landscape
            $table->json('cover_page')->nullable();       // {title, subtitle, logo_url, background_color}
            $table->json('header_config')->nullable();    // {content, height, show_page_number}
            $table->json('footer_config')->nullable();    // {content, height, show_page_number}
            $table->json('content_blocks')->nullable();   // array of block configs
            $table->boolean('include_toc')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_templates');
    }
};
