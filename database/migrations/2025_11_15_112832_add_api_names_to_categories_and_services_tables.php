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
        Schema::table('categories', function (Blueprint $table) {
            $table->string('api_category_name')->nullable()->after('name')->comment('Tên category gốc từ API (để dùng cho cronjob cập nhật)');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('api_service_name')->nullable()->after('name')->comment('Tên service gốc từ API (để dùng cho cronjob cập nhật)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('api_category_name');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('api_service_name');
        });
    }
};
