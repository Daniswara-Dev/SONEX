<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('copilot_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title', 140);
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_pinned', 'last_message_at'], 'copilot_conv_user_pin_last_idx');
            $table->index(['user_id', 'project_id', 'last_message_at'], 'copilot_conv_user_proj_last_idx');
        });

        Schema::table('copilot_messages', function (Blueprint $table) {
            $table->foreignId('conversation_id')
                ->nullable()
                ->after('project_id')
                ->constrained('copilot_conversations')
                ->cascadeOnDelete();

            $table->index(['conversation_id', 'id'], 'copilot_messages_conv_id_idx');
        });

        // Backfill riwayat copilot_messages yang sudah ada agar otomatis masuk Recents tanpa kehilangan data
        $groups = DB::table('copilot_messages')
            ->select('user_id', 'project_id')
            ->distinct()
            ->get();

        foreach ($groups as $group) {
            $baseQuery = DB::table('copilot_messages')
                ->where('user_id', $group->user_id)
                ->when(
                    $group->project_id !== null,
                    fn ($q) => $q->where('project_id', $group->project_id),
                    fn ($q) => $q->whereNull('project_id')
                );

            $firstUserMsg = (clone $baseQuery)
                ->where('role', 'user')
                ->orderBy('id')
                ->first(['content', 'attachment_name', 'created_at']);

            $firstAnyMsg = $firstUserMsg ?? (clone $baseQuery)
                ->orderBy('id')
                ->first(['content', 'attachment_name', 'created_at']);

            $lastMsg = (clone $baseQuery)
                ->orderByDesc('id')
                ->first(['created_at']);

            $rawTitle = trim((string) preg_replace('/\s+/', ' ', (string) ($firstAnyMsg->content ?? '')));
            if ($rawTitle === '' && ! empty($firstAnyMsg->attachment_name)) {
                $rawTitle = 'Lampiran: '.$firstAnyMsg->attachment_name;
            }
            $title = $rawTitle !== '' ? Str::limit($rawTitle, 60, '…') : 'Obrolan Sebelumnya';

            $createdAt = $firstAnyMsg->created_at ?? now();
            $lastAt = $lastMsg->created_at ?? $createdAt;

            $conversationId = DB::table('copilot_conversations')->insertGetId([
                'user_id' => $group->user_id,
                'project_id' => $group->project_id,
                'title' => $title,
                'is_pinned' => false,
                'last_message_at' => $lastAt,
                'created_at' => $createdAt,
                'updated_at' => $lastAt,
            ]);

            (clone $baseQuery)->update(['conversation_id' => $conversationId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('copilot_messages', function (Blueprint $table) {
            $table->dropIndex('copilot_messages_conv_id_idx');
            $table->dropConstrainedForeignId('conversation_id');
        });

        Schema::dropIfExists('copilot_conversations');
    }
};
