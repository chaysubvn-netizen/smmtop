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
            // Drop unique index trước
            $table->dropUnique(['order_id']);
        });
        
        Schema::table('orders', function (Blueprint $table) {
            // Đổi order_id thành api_order_id (mã từ API)
            $table->renameColumn('order_id', 'api_order_id');
        });
        
        Schema::table('orders', function (Blueprint $table) {
            // Thêm order_id mới (mã đơn hàng của website - 7 chữ số)
            $table->string('order_id', 20)->unique()->after('provider_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['order_id']);
            $table->dropColumn('order_id');
        });
        
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('api_order_id', 'order_id');
        });
        
        Schema::table('orders', function (Blueprint $table) {
            $table->unique('order_id');
        });
    }
};
