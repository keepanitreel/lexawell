<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_group_agent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->text('role_description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['task_group_id', 'agent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_group_agent');
    }
};
