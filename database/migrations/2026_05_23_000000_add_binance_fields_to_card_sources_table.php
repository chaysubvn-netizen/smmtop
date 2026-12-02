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
        Schema::table('card_sources', function (Blueprint $table) {
            $table->string('binance_id')->nullable()->after('partner_id');
            $table->string('account_name')->nullable()->after('binance_id');
            $table->text('api_token')->nullable()->after('partner_key');
            $table->string('qr_code_url', 512)->nullable()->after('api_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('card_sources', function (Blueprint $table) {
            $table->dropColumn(['binance_id', 'account_name', 'api_token', 'qr_code_url']);
        });
    }
};
