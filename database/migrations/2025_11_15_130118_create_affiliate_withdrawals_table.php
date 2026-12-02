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
        Schema::create('affiliate_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id', 50)->unique(); // Mã giao dịch
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->integer('amount'); // Số tiền rút (VND)
            $table->string('type', 20)->default('balance'); // balance hoặc bank
            $table->string('bank_name')->nullable(); // Tên ngân hàng
            $table->string('account_number')->nullable(); // Số tài khoản
            $table->string('account_name')->nullable(); // Chủ tài khoản
            $table->string('status', 20)->default('pending'); // pending, completed, rejected
            $table->text('note')->nullable(); // Ghi chú từ user
            $table->text('reason')->nullable(); // Lý do từ admin
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
            $table->index('status');
            $table->index('transaction_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_withdrawals');
    }
};
