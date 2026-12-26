<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->foreignId('reply_to_message_id')
                ->nullable()
                ->after('flagged_action_id')
                ->constrained('chat_messages')
                ->nullOnDelete();
            $table->timestamp('edited_at')->nullable()->after('read_by_client_at');

            $table->index(['project_id', 'edited_at'], 'chat_messages_project_edited_idx');
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropIndex('chat_messages_project_edited_idx');
            $table->dropConstrainedForeignId('reply_to_message_id');
            $table->dropColumn('edited_at');
        });
    }
};
