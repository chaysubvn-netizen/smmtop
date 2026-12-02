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
        Schema::create('product_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('username'); // tk
            $table->string('password'); // mk
            $table->string('two_factor')->nullable(); // 2fa
            $table->boolean('is_sold')->default(false); // Đã bán chưa
            $table->timestamp('sold_at')->nullable(); // Thời gian bán
            $table->foreignId('sold_to_user_id')->nullable()->constrained('users')->onDelete('set null'); // Người mua
            $table->timestamps();
            
            // Index để tìm kiếm nhanh
            $table->index(['product_id', 'is_sold']);
            $table->index('username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_items');
    }
};
