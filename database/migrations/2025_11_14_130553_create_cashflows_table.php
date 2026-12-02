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
        Schema::create('cashflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('type'); // initial, deposit, refund, order
            $table->integer('amount'); // Số tiền (có thể âm cho order)
            $table->integer('balance_before'); // Số dư trước giao dịch
            $table->integer('balance_after'); // Số dư sau giao dịch
            $table->text('description')->nullable(); // Mô tả
            $table->unsignedBigInteger('reference_id')->nullable(); // ID tham chiếu (order_id, deposit_id, etc)
            $table->string('reference_type')->nullable(); // Loại tham chiếu (Order, Deposit, etc)
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('type');
            $table->index('created_at');
            $table->index(['reference_id', 'reference_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cashflows');
    }
};
