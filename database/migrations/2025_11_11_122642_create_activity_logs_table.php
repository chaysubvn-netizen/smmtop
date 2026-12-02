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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('activity_type'); // login, logout, register, update_info, change_password, enable_2fa, disable_2fa
            $table->text('description')->nullable(); // Mô tả chi tiết hoạt động
            $table->string('ip_address', 45)->nullable(); // IPv6 có thể dài hơn
            $table->text('user_agent')->nullable(); // User agent của browser
            $table->json('metadata')->nullable(); // Lưu thêm thông tin bổ sung (JSON)
            $table->timestamps();
            
            // Index để tìm kiếm nhanh hơn
            $table->index(['user_id', 'created_at']);
            $table->index('activity_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
