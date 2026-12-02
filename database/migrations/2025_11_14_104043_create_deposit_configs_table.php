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
        Schema::create('deposit_configs', function (Blueprint $table) {
            $table->id();
            $table->text('invoice_content_template'); // Template nội dung hóa đơn (có thể random)
            $table->integer('invoice_expire_minutes')->default(30); // Thời gian hóa đơn tồn tại (phút)
            $table->integer('min_amount')->default(10000); // Số tiền tối thiểu
            $table->integer('max_amount')->default(100000000); // Số tiền tối đa
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_configs');
    }
};
