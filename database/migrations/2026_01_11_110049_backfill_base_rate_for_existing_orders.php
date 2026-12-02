<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Backfill base_rate cho các orders cũ (các orders chưa có base_rate)
        // Lấy giá gốc từ service->rate tại thời điểm hiện tại
        // Lưu ý: Với các orders cũ, không thể lấy được giá gốc chính xác tại thời điểm tạo đơn,
        // nhưng ít nhất sẽ dùng giá hiện tại của service để tính profit ổn định hơn
        
        DB::statement("
            UPDATE orders 
            SET base_rate = (
                SELECT rate 
                FROM services 
                WHERE services.id = orders.service_id 
                LIMIT 1
            )
            WHERE base_rate IS NULL 
            AND service_id IS NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không cần rollback - giữ nguyên dữ liệu đã backfill
        // Nếu muốn rollback, có thể set base_rate = NULL nhưng không cần thiết
    }
};
