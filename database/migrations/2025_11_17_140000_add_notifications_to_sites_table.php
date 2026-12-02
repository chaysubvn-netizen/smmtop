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
            $table->text('alert_notification')->nullable()->after('usd_exchange_rate');
            $table->text('modal_notification')->nullable()->after('alert_notification');
            $table->boolean('alert_notification_enabled')->default(false)->after('modal_notification');
            $table->boolean('modal_notification_enabled')->default(false)->after('alert_notification_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn([
                'alert_notification',
                'modal_notification',
                'alert_notification_enabled',
                'modal_notification_enabled',
            ]);
        });
    }
};

