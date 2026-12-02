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
        Schema::create('blocked_ips', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address', 45)->unique(); // Support IPv4 and IPv6
            $table->integer('attempts')->default(0); // Số lần đăng nhập thất bại
            $table->boolean('is_banned')->default(true); // Trạng thái bị chặn
            $table->text('reason')->nullable(); // Lý do chặn
            $table->timestamp('banned_at')->nullable(); // Thời gian bị chặn
            $table->timestamp('expires_at')->nullable(); // Thời gian hết hạn chặn (null = vĩnh viễn)
            $table->timestamps();
            
            $table->index('ip_address');
            $table->index('is_banned');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocked_ips');
    }
};
