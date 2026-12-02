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
        Schema::create('refills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->string('refill_id')->unique(); // Refill ID từ API
            $table->string('status')->default('Pending'); // Pending, Completed
            $table->text('api_response')->nullable(); // JSON response từ API
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
            $table->index('status');
            $table->index('refill_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refills');
    }
};
