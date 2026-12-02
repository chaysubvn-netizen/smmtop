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
        Schema::create('telegram_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // register, deposit, order_api, refund, refill, affiliate_withdraw, ticket_new, ticket_user_reply
            $table->text('message')->nullable(); // Message đã được replace variables
            $table->json('variables')->nullable(); // Variables đã sử dụng
            $table->boolean('status')->default(false); // true = success, false = failed
            $table->json('response')->nullable(); // Response từ Telegram API
            $table->text('error_message')->nullable(); // Error message nếu có
            $table->timestamps();
            
            $table->index('type');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_logs');
    }
};
