<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('chat_room_token', 64)->nullable()->unique()->after('status');
            $table->boolean('chat_enabled')->default(true)->after('chat_room_token');
            $table->text('freelancer_chat_public_key')->nullable()->after('chat_enabled');
            $table->text('freelancer_encrypted_room_key')->nullable()->after('freelancer_chat_public_key');
            $table->string('freelancer_key_wrap_iv', 64)->nullable()->after('freelancer_encrypted_room_key');
            $table->text('freelancer_key_wrapped_by_public_key')->nullable()->after('freelancer_key_wrap_iv');
        });

        Schema::create('project_client_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('email', 180);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'expires_at']);
        });

        Schema::create('project_client_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('verified_email', 180);
            $table->string('device_label', 160)->nullable();
            $table->string('device_token_hash', 64)->unique();
            $table->text('public_key')->nullable();
            $table->text('encrypted_room_key')->nullable();
            $table->string('key_wrap_iv', 64)->nullable();
            $table->text('key_wrapped_by_public_key')->nullable();
            $table->timestamp('verified_at');
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'revoked_at']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('sender_role', 25);
            $table->string('sender_name', 150);
            $table->longText('ciphertext');
            $table->string('iv', 64);
            $table->foreignId('agent_action_id')->nullable()->constrained('agent_actions')->nullOnDelete();
            $table->foreignId('flagged_action_id')->nullable()->constrained('agent_actions')->nullOnDelete();
            $table->timestamp('read_by_freelancer_at')->nullable();
            $table->timestamp('read_by_client_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['project_id', 'id']);
            $table->index(['project_id', 'sender_role', 'read_by_freelancer_at'], 'chat_messages_unread_freelancer_idx');
        });

        Schema::create('copilot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->longText('content');
            $table->json('tool_calls')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'project_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('copilot_messages');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('project_client_devices');
        Schema::dropIfExists('project_client_otps');

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'chat_room_token',
                'chat_enabled',
                'freelancer_chat_public_key',
                'freelancer_encrypted_room_key',
                'freelancer_key_wrap_iv',
                'freelancer_key_wrapped_by_public_key',
            ]);
        });
    }
};
