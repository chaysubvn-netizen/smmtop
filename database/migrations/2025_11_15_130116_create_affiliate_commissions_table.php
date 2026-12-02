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
        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Người nhận hoa hồng
            $table->foreignId('referred_user_id')->constrained('users')->onDelete('cascade'); // Người được giới thiệu
            $table->foreignId('deposit_id')->nullable()->constrained('deposits')->onDelete('set null'); // Đơn nạp tiền
            $table->integer('amount'); // Số tiền hoa hồng (VND)
            $table->string('type', 20)->default('regular'); // first_deposit hoặc regular
            $table->text('note')->nullable(); // Ghi chú
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
            $table->index(['referred_user_id', 'created_at']);
            $table->index('deposit_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');
    }
};
