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
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tên ngân hàng
            $table->string('code'); // Mã ngân hàng (TPBANK, VCB, ACB, MBBANK, BIDV)
            $table->string('account_number'); // Số tài khoản
            $table->string('account_name'); // Tên chủ tài khoản
            $table->text('api_token'); // Token API
            $table->string('icon')->nullable(); // Icon ngân hàng
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banks');
    }
};
