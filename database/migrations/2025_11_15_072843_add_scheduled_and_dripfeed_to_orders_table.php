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
            // Scheduled order fields
            $table->timestamp('scheduled_time')->nullable()->after('status'); // Thời gian đặt lịch chạy
            $table->boolean('is_scheduled')->default(false)->after('scheduled_time'); // Đánh dấu đơn hàng đặt lịch
            
            // Dripfeed fields
            $table->boolean('is_dripfeed')->default(false)->after('is_scheduled'); // Đánh dấu đơn hàng dripfeed
            $table->integer('dripfeed_runs')->nullable()->after('is_dripfeed'); // Số lần chạy dripfeed
            $table->integer('dripfeed_interval')->nullable()->after('dripfeed_runs'); // Khoảng thời gian giữa các lần chạy (phút)
            $table->integer('dripfeed_current_run')->default(0)->after('dripfeed_interval'); // Lần chạy hiện tại
            $table->timestamp('dripfeed_next_run')->nullable()->after('dripfeed_current_run'); // Thời gian chạy lần tiếp theo
            
            // Indexes
            $table->index('scheduled_time');
            $table->index('is_scheduled');
            $table->index('is_dripfeed');
            $table->index('dripfeed_next_run');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['scheduled_time']);
            $table->dropIndex(['is_scheduled']);
            $table->dropIndex(['is_dripfeed']);
            $table->dropIndex(['dripfeed_next_run']);
            
            $table->dropColumn([
                'scheduled_time',
                'is_scheduled',
                'is_dripfeed',
                'dripfeed_runs',
                'dripfeed_interval',
                'dripfeed_current_run',
                'dripfeed_next_run',
            ]);
        });
    }
};
