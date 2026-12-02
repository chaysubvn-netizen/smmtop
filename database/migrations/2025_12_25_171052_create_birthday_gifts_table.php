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
        Schema::create('birthday_gifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('site_id')->nullable()->constrained('sites')->onDelete('cascade');
            $table->integer('amount')->default(0); // Số tiền gift
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->date('birthday_date'); // Ngày sinh nhật được yêu cầu
            $table->date('requested_date'); // Ngày yêu cầu
            $table->text('admin_note')->nullable(); // Ghi chú của admin
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('status');
            $table->index('birthday_date');
            $table->index(['user_id', 'birthday_date']); // Tránh spam cùng ngày
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('birthday_gifts');
    }
};
