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
        Schema::table('sites', function (Blueprint $table) {
            $table->string('zalo_bot_token')->nullable()->after('telegram_enabled');
            $table->string('zalo_chat_id')->nullable()->after('zalo_bot_token');
            $table->string('zalo_webhook_url')->nullable()->after('zalo_chat_id');
            $table->string('zalo_webhook_secret_token')->nullable()->after('zalo_webhook_url');
            $table->boolean('zalo_enabled')->default(false)->after('zalo_webhook_secret_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn([
                'zalo_bot_token',
                'zalo_chat_id',
                'zalo_webhook_url',
                'zalo_webhook_secret_token',
                'zalo_enabled',
            ]);
        });
    }
};
