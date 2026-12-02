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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_category_id')->constrained('product_categories')->onDelete('cascade');
            $table->string('name'); // Tên sản phẩm
            $table->string('slug')->unique(); // Slug cho URL
            $table->text('description')->nullable(); // Mô tả sản phẩm
            $table->text('content')->nullable(); // Nội dung chi tiết
            $table->string('image')->nullable(); // Hình ảnh sản phẩm
            $table->decimal('price', 15, 2); // Giá sản phẩm
            $table->decimal('sale_price', 15, 2)->nullable(); // Giá khuyến mãi
            $table->integer('stock')->default(0); // Số lượng tồn kho (0 = không giới hạn)
            $table->string('sku')->nullable()->unique(); // Mã SKU
            $table->json('attributes')->nullable(); // Thuộc tính sản phẩm (màu sắc, kích thước, etc.)
            $table->boolean('is_active')->default(true); // Trạng thái hoạt động
            $table->boolean('is_featured')->default(false); // Sản phẩm nổi bật
            $table->integer('order')->default(0); // Thứ tự hiển thị
            $table->integer('views')->default(0); // Số lượt xem
            $table->integer('sales_count')->default(0); // Số lượng đã bán
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
