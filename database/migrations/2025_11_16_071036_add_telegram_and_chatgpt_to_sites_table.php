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
            $table->string('telegram_bot_token')->nullable()->after('google_client_secret');
            $table->string('telegram_chat_id')->nullable()->after('telegram_bot_token');
            $table->boolean('telegram_enabled')->default(false)->after('telegram_chat_id');
            $table->string('chatgpt_api_key')->nullable()->after('telegram_enabled');
            $table->string('chatgpt_model')->nullable()->default('gpt-4o-mini')->after('chatgpt_api_key');
            $table->boolean('chatgpt_enabled')->default(false)->after('chatgpt_model');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn([
                'telegram_bot_token',
                'telegram_chat_id',
                'telegram_enabled',
                'chatgpt_api_key',
                'chatgpt_model',
                'chatgpt_enabled',
            ]);
        });
    }
};
