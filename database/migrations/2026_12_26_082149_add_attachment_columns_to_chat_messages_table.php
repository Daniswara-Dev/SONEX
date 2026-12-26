<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->string('attachment_path', 255)->nullable()->after('iv');
            $table->string('attachment_iv', 64)->nullable()->after('attachment_path');
            $table->string('attachment_kind', 20)->nullable()->after('attachment_iv');
            $table->unsignedBigInteger('attachment_size')->nullable()->after('attachment_kind');
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn([
                'attachment_path',
                'attachment_iv',
                'attachment_kind',
                'attachment_size',
            ]);
        });
    }
};
