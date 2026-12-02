<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('card_sources')) {
            return;
        }

        if (! Schema::hasColumn('card_sources', 'binance_id')) {
            Schema::table('card_sources', function (Blueprint $table) {
                $table->string('binance_id')->nullable()->after('partner_id');
            });
        }

        if (! Schema::hasColumn('card_sources', 'account_name')) {
            Schema::table('card_sources', function (Blueprint $table) {
                $table->string('account_name')->nullable()->after('binance_id');
            });
        }

        if (! Schema::hasColumn('card_sources', 'api_token')) {
            Schema::table('card_sources', function (Blueprint $table) {
                $table->text('api_token')->nullable()->after('partner_key');
            });
        }

        if (! Schema::hasColumn('card_sources', 'qr_code_url')) {
            Schema::table('card_sources', function (Blueprint $table) {
                $table->string('qr_code_url', 512)->nullable()->after('api_token');
            });
        }

        Schema::table('card_sources', function (Blueprint $table) {
            $table->text('partner_key')->nullable()->change();
            $table->text('api_token')->nullable()->change();
            $table->string('qr_code_url', 512)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Shrinking encrypted credentials can truncate existing production data.
    }
};
