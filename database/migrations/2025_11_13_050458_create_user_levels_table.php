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
        Schema::create('user_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // dong, bac, vang, bach_kim, kim_cuong
            $table->string('display_name'); // Bronze, Silver, Gold, Platinum, Diamond
            $table->integer('order')->default(0); // Thứ tự hiển thị (1=Bronze, 2=Silver, ...)
            $table->bigInteger('min_deposit')->default(0); // Mốc nạp tiền tối thiểu để đạt cấp bậc này (VND)
            $table->text('description')->nullable(); // Mô tả cấp bậc
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tạo 4 cấp bậc mặc định
        $levels = [
            [
                'name' => 'dong',
                'display_name' => 'Đồng',
                'order' => 1,
                'min_deposit' => 0,
                'description' => 'Cấp bậc Đồng - Cấp bậc cơ bản',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'bac',
                'display_name' => 'Bạc',
                'order' => 2,
                'min_deposit' => 100000,
                'description' => 'Cấp bậc Bạc - Nạp từ 100,000 VNĐ',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'vang',
                'display_name' => 'Vàng',
                'order' => 3,
                'min_deposit' => 500000,
                'description' => 'Cấp bậc Vàng - Nạp từ 500,000 VNĐ',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'bach_kim',
                'display_name' => 'Bạch Kim',
                'order' => 4,
                'min_deposit' => 2000000,
                'description' => 'Cấp bậc Bạch Kim - Nạp từ 2,000,000 VNĐ',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        // Chỉ insert các level chưa tồn tại
        foreach ($levels as $level) {
            if (!DB::table('user_levels')->where('name', $level['name'])->exists()) {
                DB::table('user_levels')->insert($level);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_levels');
    }
};
