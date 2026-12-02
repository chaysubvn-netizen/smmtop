<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('users', function (Blueprint $table) {
        $table->string('two_factor_method', 20)->default('authenticator')->after('two_factor_enabled');
        $table->string('telegram_chat_id')->nullable()->after('zalo_id');
        $table->string('telegram_username')->nullable()->after('telegram_chat_id');
        $table->string('telegram_link_token', 64)->nullable()->after('telegram_username');
        $table->timestamp('telegram_link_expires_at')->nullable()->after('telegram_link_token');
    }); }
    public function down(): void { Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['two_factor_method', 'telegram_chat_id', 'telegram_username', 'telegram_link_token', 'telegram_link_expires_at']);
    }); }
};
