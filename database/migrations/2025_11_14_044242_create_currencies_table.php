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
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tên tiền tệ (ví dụ: Đồng, Dollar)
            $table->string('code', 10)->unique(); // Mã tiền tệ (ví dụ: VND, USD, AED)
            $table->string('symbol_left', 10)->nullable(); // Ký hiệu bên trái (ví dụ: $)
            $table->string('symbol_right', 10)->nullable(); // Ký hiệu bên phải (ví dụ: ₫)
            $table->decimal('rate_to_vnd', 15, 4)->default(1); // Tỷ giá so với VND (1 code = ? VND)
            $table->integer('decimal_places')->default(0); // Số chữ số thập phân
            $table->string('thousand_separator', 1)->default(','); // Dấu phân cách hàng nghìn (ví dụ: , hoặc .)
            $table->boolean('is_default')->default(false); // Có phải tiền tệ mặc định không
            $table->boolean('is_active')->default(true); // Trạng thái hoạt động
            $table->timestamps();
        });

        // Tạo currency VND mặc định (nếu chưa tồn tại)
        if (!DB::table('currencies')->where('code', 'VND')->exists()) {
            DB::table('currencies')->insert([
                'name' => 'Đồng',
                'code' => 'VND',
                'symbol_left' => '',
                'symbol_right' => '₫',
                'rate_to_vnd' => 1,
                'decimal_places' => 0,
                'thousand_separator' => ',',
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
