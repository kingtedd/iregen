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
        Schema::table('users', function (Blueprint $table) {
            // Add tenant_id as first column
            $table->uuid('tenant_id')->after('id')->index();
            // Add is_active flag
            $table->boolean('is_active')->after('password')->default(true);
            // Add soft deletes
            $table->softDeletes();
            
            // Add unique constraint on email per tenant
            $table->unique(['tenant_id', 'email']);
            // Add foreign key to tenants
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropUnique(['tenant_id', 'email']);
            $table->dropColumn(['tenant_id', 'is_active', 'deleted_at']);
        });
    }
};
