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
        Schema::table('api_definitions', function (Blueprint $table) {
            // Add new fields for template-based parameters
            $table->json('request_template')->nullable()->after('endpoint');
            $table->json('variables')->nullable()->after('request_template');
            $table->text('description')->nullable()->after('variables');
            
            // Rename parameters to query_params for clarity (if exists)
            // Note: Keep old parameters field for backward compatibility
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('api_definitions', function (Blueprint $table) {
            $table->dropColumn(['request_template', 'variables', 'description']);
        });
    }
};
