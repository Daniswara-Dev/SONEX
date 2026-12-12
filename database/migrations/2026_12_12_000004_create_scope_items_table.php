<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scope_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_action_id')->nullable()->constrained('agent_actions')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->boolean('is_addon')->default(false);
            $table->decimal('estimated_hours', 5, 2)->nullable();
            $table->unsignedBigInteger('addon_fee')->default(0);
            $table->string('status', 25)->default('baseline');
            $table->timestamps();

            $table->index(['project_id', 'is_addon']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scope_items');
    }
};
