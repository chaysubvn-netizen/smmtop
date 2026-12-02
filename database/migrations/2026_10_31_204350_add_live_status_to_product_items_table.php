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
        Schema::table('product_items', function (Blueprint $table) {
            $table->string('live_status', 20)->default('live')->after('is_sold'); // live, die, unknown
            $table->timestamp('last_checked_at')->nullable()->after('live_status');
            $table->index(['product_id', 'is_sold', 'live_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_items', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'is_sold', 'live_status']);
            $table->dropColumn(['live_status', 'last_checked_at']);
        });
    }
};
