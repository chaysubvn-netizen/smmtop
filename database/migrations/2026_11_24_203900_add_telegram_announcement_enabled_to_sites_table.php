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
        if (Schema::hasTable('sites') && !Schema::hasColumn('sites', 'telegram_announcement_enabled')) {
            Schema::table('sites', function (Blueprint $table) {
                $table->boolean('telegram_announcement_enabled')->default(true)->after('telegram_announcement_embed_url');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sites') && Schema::hasColumn('sites', 'telegram_announcement_enabled')) {
            Schema::table('sites', function (Blueprint $table) {
                $table->dropColumn('telegram_announcement_enabled');
            });
        }
    }
};
