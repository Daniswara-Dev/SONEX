<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->uuid('run_id')->index();
            $table->longText('trigger_message');
            $table->string('action_type', 40)->default('SCOPE_CREEP_ADDON');
            $table->boolean('is_out_of_scope')->default(false);
            $table->text('ai_reasoning');
            $table->json('comparison_data')->nullable();
            $table->json('tool_payload');
            $table->string('selected_tone', 20)->default('professional');
            $table->unsignedBigInteger('final_addon_fee')->default(0);
            $table->string('invoice_number', 50)->nullable()->unique();
            $table->string('invoice_pdf_path', 255)->nullable();
            $table->string('status', 30)->default('PENDING_APPROVAL');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->text('execution_error')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_actions');
    }
};
