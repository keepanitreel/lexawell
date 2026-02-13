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
        Schema::table('agents', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->text('system_prompt')->nullable()->change();
            $table->text('prompt_persona')->nullable()->after('system_prompt');
            $table->text('prompt_instructions')->nullable()->after('prompt_persona');
            $table->text('prompt_constraints')->nullable()->after('prompt_instructions');
            $table->text('prompt_output_format')->nullable()->after('prompt_constraints');

            $table->dropUnique(['slug']);
            $table->unique(['team_id', 'slug']);
        });

        Schema::table('agent_tool', function (Blueprint $table) {
            $table->json('configuration')->nullable()->after('tool_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agent_tool', function (Blueprint $table) {
            $table->dropColumn('configuration');
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->dropUnique(['team_id', 'slug']);
            $table->unique('slug');

            $table->text('system_prompt')->nullable(false)->change();
            $table->dropConstrainedForeignId('team_id');
            $table->dropColumn([
                'prompt_persona',
                'prompt_instructions',
                'prompt_constraints',
                'prompt_output_format',
            ]);
        });
    }
};
