<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->boolean('openai_enabled')->default(false)->after('telegram_enabled');
            $table->string('openai_api_key', 500)->nullable()->after('openai_enabled');
            $table->string('openai_model', 100)->nullable()->default('gpt-5-mini')->after('openai_api_key');
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['openai_enabled', 'openai_api_key', 'openai_model']);
        });
    }
};
