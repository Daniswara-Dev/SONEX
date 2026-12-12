<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('agent_action_id')->nullable()->constrained('agent_actions')->cascadeOnDelete();
            $table->uuid('run_id')->index();
            $table->unsignedSmallInteger('step_order')->default(1);
            $table->string('step_name', 160);
            $table->string('tool_name', 80)->nullable();
            $table->string('status', 20)->default('completed');
            $table->json('detail')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['run_id', 'step_order']);
            $table->index(['project_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_logs');
    }
};
