<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    /**
     * Cho phép admin_username, admin_password, admin_email, admin_phone là nullable
     * vì flow tạo child panel không còn yêu cầu nhập thông tin admin nữa.
     * Chủ panel sẽ tự cài đặt qua trang /install.
     */
    public function up(): void
    {
        Schema::table('child_panels', function (Blueprint $table) {
            $table->string('admin_username')->nullable()->change();
            $table->string('admin_password')->nullable()->change();
            $table->string('admin_email')->nullable()->change();
            $table->string('admin_phone')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('child_panels', function (Blueprint $table) {
            $table->string('admin_username')->nullable(false)->change();
            $table->string('admin_password')->nullable(false)->change();
            $table->string('admin_email')->nullable(false)->change();
            $table->string('admin_phone')->nullable(false)->change();
        });
    }
};
