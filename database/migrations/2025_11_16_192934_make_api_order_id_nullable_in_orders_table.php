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
        Schema::table('orders', function (Blueprint $table) {
            // Allow api_order_id to be nullable for scheduled orders
            // Scheduled orders don't have api_order_id until cron job processes them
            $table->string('api_order_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Revert back to not nullable
            // Note: This may fail if there are existing null values
            $table->string('api_order_id')->nullable(false)->change();
        });
    }
};
