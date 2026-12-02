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
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('title')->nullable(); // Tiêu đề phiên chat (có thể tự động tạo từ tin nhắn đầu)
            $table->timestamp('last_message_at')->nullable(); // Thời gian tin nhắn cuối
            $table->boolean('is_active')->default(true); // Phiên đang hoạt động hay đã đóng
            $table->timestamps();

            $table->index('user_id');
            $table->index('is_active');
            $table->index('last_message_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};
