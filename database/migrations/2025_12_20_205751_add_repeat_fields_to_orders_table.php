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
            // Repeat order fields
            $table->boolean('is_repeat')->default(false)->after('dripfeed_next_run'); // Đánh dấu đơn hàng có lặp lại
            $table->integer('repeat_count')->nullable()->after('is_repeat'); // Số lượng lặp lại
            $table->integer('repeat_interval')->nullable()->after('repeat_count'); // Giãn cách giữa các lần lặp (phút)
            $table->integer('repeat_current_count')->default(0)->after('repeat_interval'); // Số lần đã lặp lại
            $table->unsignedBigInteger('repeat_parent_order_id')->nullable()->after('repeat_current_count'); // ID đơn hàng gốc (nếu là đơn hàng lặp lại)
            
            // Indexes
            $table->index('is_repeat');
            $table->index('repeat_parent_order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['is_repeat']);
            $table->dropIndex(['repeat_parent_order_id']);
            $table->dropColumn([
                'is_repeat',
                'repeat_count',
                'repeat_interval',
                'repeat_current_count',
                'repeat_parent_order_id',
            ]);
        });
    }
};
