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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('service_id')->constrained('services')->onDelete('cascade');
            $table->foreignId('provider_id')->constrained('providers')->onDelete('cascade');
            $table->string('order_id')->unique(); // Mã đơn hàng từ API
            $table->string('link'); // Liên kết
            $table->text('comments')->nullable(); // Bình luận (cho Custom Comments)
            $table->string('status')->default('Pending'); // Trạng thái: Pending, Processing, In progress, Completed, Partial, Canceled
            $table->decimal('charge', 15, 2)->default(0); // Số tiền đã thanh toán
            $table->integer('quantity')->default(0); // Số lượng cần tăng
            $table->integer('start_count')->default(0); // Ban đầu
            $table->integer('remains')->default(0); // Còn lại
            $table->text('api_data')->nullable(); // Dữ liệu gửi đến API (JSON)
            $table->text('api_response')->nullable(); // Phản hồi từ API (JSON)
            $table->timestamps();
            
            // Index để tìm kiếm nhanh
            $table->index(['user_id', 'status']);
            $table->index('order_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
