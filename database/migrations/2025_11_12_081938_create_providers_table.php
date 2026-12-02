<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tên nhà cung cấp
            $table->string('domain'); // Domain API
            $table->string('api_key'); // API Key
            $table->enum('currency', ['USD', 'VND'])->default('USD'); // Loại tiền tệ
            $table->decimal('exchange_rate', 10, 2)->nullable(); // Tỷ giá quy đổi (1 USD = ? VND, null nếu VND)
            $table->enum('pricing_type', ['per_1000', 'per_1'])->default('per_1000'); // Cách tính giá: per_1000 = rate là giá cho 1000 đơn vị, per_1 = rate là giá cho 1 đơn vị
            $table->boolean('is_active')->default(true); // Trạng thái hoạt động
            $table->decimal('balance', 15, 2)->default(0); // Số dư (tự động cập nhật)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('providers');
    }
};
