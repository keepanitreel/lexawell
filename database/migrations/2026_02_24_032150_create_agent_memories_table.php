<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_memories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->text('content');
            $table->string('category')->default('fact');
            $table->string('content_hash', 64);
            $table->unsignedInteger('recall_count')->default(0);
            $table->timestamp('last_recalled_at')->nullable();
            $table->timestamps();

            $table->unique(['team_id', 'agent_id', 'content_hash']);
            $table->index(['team_id', 'agent_id']);
        });

        // Add vector column on PostgreSQL, text fallback on SQLite
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE agent_memories ADD COLUMN embedding vector(1536)');
        } else {
            Schema::table('agent_memories', function (Blueprint $table) {
                $table->text('embedding')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_memories');
    }
};
