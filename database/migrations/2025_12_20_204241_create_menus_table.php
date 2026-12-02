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
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('href')->nullable();
            $table->string('icon')->nullable();
            $table->integer('position')->default(1); // 1=Trên cùng menu chính, 2=Dưới cùng menu chính, 3=Trên cùng menu dịch vụ, 4=Dưới cùng menu dịch vụ
            $table->integer('order')->default(0);
            $table->boolean('status')->default(true); // 1=Hiển thị, 0=Ẩn
            $table->string('target')->default('_self'); // _self, _blank
            $table->text('content')->nullable();
            $table->unsignedBigInteger('parent_id')->default(0);
            $table->timestamps();
            
            $table->index(['position', 'status', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
