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
        Schema::table('data_sources', function (Blueprint $table) {
            $table->text('ai_context')->nullable()->after('configuration');
            $table->json('schema_cache')->nullable()->after('ai_context');
            $table->timestamp('schema_cached_at')->nullable()->after('schema_cache');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_sources', function (Blueprint $table) {
            $table->dropColumn(['ai_context', 'schema_cache', 'schema_cached_at']);
        });
    }
};
