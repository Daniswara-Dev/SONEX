<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('client_name', 150);
            $table->string('client_email', 180);
            $table->longText('raw_brief');
            $table->string('brief_file_path', 255)->nullable();
            $table->unsignedBigInteger('base_budget')->default(0);
            $table->unsignedBigInteger('approved_addon_total')->default(0);
            $table->unsignedTinyInteger('max_revisions')->default(2);
            $table->unsignedTinyInteger('used_revisions')->default(0);
            $table->date('deadline')->nullable();
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->string('risk_level', 20)->default('safe');
            $table->json('red_flags')->nullable();
            $table->text('audit_summary')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'risk_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
