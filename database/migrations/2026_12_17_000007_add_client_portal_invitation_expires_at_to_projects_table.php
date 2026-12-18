<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('client_portal_invitation_expires_at')
                ->nullable()
                ->after('chat_enabled');
        });

        // Backfill project lama agar link undangan tetap memiliki masa berlaku.
        $ttlDays = max(1, (int) config('sonex.client_portal.invitation_ttl_days', 14));

        DB::table('projects')
            ->whereNull('client_portal_invitation_expires_at')
            ->update(['client_portal_invitation_expires_at' => now()->addDays($ttlDays)]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('client_portal_invitation_expires_at');
        });
    }
};
