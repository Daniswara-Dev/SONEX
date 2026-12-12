<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('profession', 120)->nullable()->after('email');
            $table->unsignedBigInteger('hourly_rate')->default(150000)->after('profession');
            $table->string('default_tone', 20)->default('professional')->after('hourly_rate');
            $table->boolean('auto_mask_pii')->default(true)->after('default_tone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['profession', 'hourly_rate', 'default_tone', 'auto_mask_pii']);
        });
    }
};
