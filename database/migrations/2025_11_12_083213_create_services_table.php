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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade'); // Danh mục
            $table->foreignId('provider_id')->constrained('providers')->onDelete('cascade'); // Nhà cung cấp
            $table->integer('service_id'); // Service ID từ API của provider
            $table->string('name'); // Tên dịch vụ
            $table->text('desc')->nullable(); // Mô tả dịch vụ
            $table->string('type')->default('Default'); // Loại dịch vụ: Default, Package, Custom Comments, Custom Comments Package, Mentions Hashtag, Subscriptions, SEO
            $table->decimal('rate', 15, 2); // Giá (từ API của provider, đã quy đổi về VND)
            $table->integer('min'); // Số lượng tối thiểu
            $table->integer('max'); // Số lượng tối đa
            $table->boolean('refill')->default(false); // Có hỗ trợ refill không
            $table->boolean('cancel')->default(false); // Có hỗ trợ cancel không
            $table->boolean('dripfeed')->default(false); // Có hỗ trợ dripfeed không
            $table->boolean('is_active')->default(true); // Trạng thái hoạt động
            $table->timestamps();
            
            // Index để tìm kiếm nhanh
            $table->index(['category_id', 'provider_id']);
            $table->index('service_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
