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
            // Thêm cột base_rate để lưu giá gốc của dịch vụ tại thời điểm tạo đơn
            // Giúp tính lợi nhuận chính xác ngay cả khi giá dịch vụ thay đổi sau này
            $table->decimal('base_rate', 15, 2)->nullable()->after('charge');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('base_rate');
        });
    }
};
