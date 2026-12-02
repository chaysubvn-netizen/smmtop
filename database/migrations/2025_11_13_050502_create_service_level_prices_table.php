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
        Schema::create('service_level_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->onDelete('cascade');
            $table->string('level')->index(); // dong, bac, vang, bach_kim, kim_cuong
            $table->decimal('price_increase_percent', 5, 2)->default(0); // % tăng giá (ví dụ: 20.00 = 20%)
            $table->timestamps();
            
            // Unique constraint: mỗi service chỉ có 1 cấu hình cho mỗi level
            $table->unique(['service_id', 'level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_level_prices');
    }
};
