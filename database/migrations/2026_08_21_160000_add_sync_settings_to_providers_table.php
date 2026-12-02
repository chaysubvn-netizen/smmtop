<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->boolean('sync_categories')->default(true)->after('pricing_type');
            $table->boolean('sync_services')->default(true)->after('sync_categories');
            $table->boolean('sync_prices')->default(true)->after('sync_services');
            $table->boolean('update_names')->default(false)->after('sync_prices');
            $table->boolean('sanitize_html')->default(true)->after('update_names');
            $table->boolean('sync_advanced')->default(false)->after('sanitize_html');
            $table->decimal('profit_percentage', 8, 2)->default(0)->after('sync_advanced');
            $table->unsignedInteger('cron_order_limit')->default(50)->after('profit_percentage');
            $table->decimal('low_balance_threshold', 15, 2)->nullable()->after('cron_order_limit');
        });
    }

    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->dropColumn([
                'sync_categories', 'sync_services', 'sync_prices', 'update_names',
                'sanitize_html', 'sync_advanced', 'profit_percentage',
                'cron_order_limit', 'low_balance_threshold',
            ]);
        });
    }
};