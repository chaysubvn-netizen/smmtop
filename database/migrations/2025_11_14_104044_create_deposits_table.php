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
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('bank_id')->constrained()->onDelete('cascade');
            $table->string('invoice_code')->unique(); // Mã hóa đơn (random)
            $table->text('invoice_content'); // Nội dung chuyển khoản
            $table->integer('amount'); // Số tiền
            $table->integer('status')->default(0); // 0: Chờ xử lý, 1: Đã nạp, 2: Hủy
            $table->timestamp('expires_at'); // Thời gian hết hạn
            $table->string('transaction_id')->nullable(); // ID giao dịch từ API
            $table->text('transaction_data')->nullable(); // Dữ liệu giao dịch từ API (JSON)
            $table->timestamp('completed_at')->nullable(); // Thời gian hoàn thành
            $table->timestamps();
            
            $table->index('invoice_code');
            $table->index('status');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
