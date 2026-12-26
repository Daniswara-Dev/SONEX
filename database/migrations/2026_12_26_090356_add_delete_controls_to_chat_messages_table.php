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
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->timestamp('deleted_for_everyone_at')->nullable()->after('edited_at');
            $table->timestamp('hidden_for_freelancer_at')->nullable()->after('deleted_for_everyone_at');
            $table->timestamp('hidden_for_client_at')->nullable()->after('hidden_for_freelancer_at');
            $table->timestamp('state_updated_at')->nullable()->after('hidden_for_client_at');

            $table->index(['project_id', 'state_updated_at'], 'chat_messages_project_state_updated_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropIndex('chat_messages_project_state_updated_idx');
            $table->dropColumn([
                'deleted_for_everyone_at',
                'hidden_for_freelancer_at',
                'hidden_for_client_at',
                'state_updated_at',
            ]);
        });
    }
};
