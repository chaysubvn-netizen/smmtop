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
        Schema::create('affiliate_configs', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->decimal('deposit_commission_percent', 5, 2)->default(0); // Hoa hồng nạp tiền mãi mãi (%)
            $table->decimal('first_deposit_commission_percent', 5, 2)->default(0); // Hoa hồng nạp tiền lần đầu (%)
            $table->integer('first_deposit_max')->default(0); // Tối đa hoa hồng lần đầu (VND)
            $table->integer('min_withdraw_amount')->default(10000); // Số tiền rút tối thiểu (VND)
            $table->json('withdraw_methods')->nullable(); // Phương thức rút tiền ['Vietcombank', 'MBBank', 'Techcombank']
            $table->text('note')->nullable(); // Lưu ý
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_configs');
    }
};
