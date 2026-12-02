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
        Schema::create('deposit_milestones', function (Blueprint $table) {
            $table->id();
            $table->integer('min_amount'); // Số tiền nạp tối thiểu (VND)
            $table->decimal('bonus_percent', 5, 2); // Khuyến mãi % (VD: 10.00 = 10%)
            $table->integer('bonus_time')->nullable(); // Thời gian thêm (số ngày, có thể null)
            $table->integer('order')->default(0); // Thứ tự sắp xếp
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('min_amount');
            $table->index('is_active');
            $table->index('order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_milestones');
    }
};
