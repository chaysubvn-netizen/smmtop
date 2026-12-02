<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration 
{
    /**
     * Run the migrations.
     * 
     * Vấn đề: Các bảng products và users có unique index toàn cục trên các trường 
     * slug, sku, email, username. Điều này khiến các site con (child panels) 
     * không thể dùng chung các giá trị này.
     * 
     * Giải pháp: Chuyển các unique index thành composite (site_id, trường) 
     * để đảm bảo tính duy nhất TRÊN TỪNG SITE.
     */
    public function up(): void
    {
        // 1. Fix bảng products
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                // Drop index cũ nếu tồn tại
                try {
                    $table->dropUnique(['slug']);
                }
                catch (\Exception $e) {
                }

                try {
                    $table->dropUnique(['sku']);
                }
                catch (\Exception $e) {
                }

                // Tạo index mới kết hợp site_id
                $table->unique(['site_id', 'slug'], 'products_site_id_slug_unique');
                $table->unique(['site_id', 'sku'], 'products_site_id_sku_unique');
            });
        }

        // 2. Fix bảng users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                // Drop index cũ nếu tồn tại
                try {
                    $table->dropUnique(['email']);
                }
                catch (\Exception $e) {
                }

                try {
                    $table->dropUnique(['username']);
                }
                catch (\Exception $e) {
                }

                // Tạo index mới kết hợp site_id
                $table->unique(['site_id', 'email'], 'users_site_id_email_unique');
                $table->unique(['site_id', 'username'], 'users_site_id_username_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Products
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropUnique('products_site_id_slug_unique');
                $table->dropUnique('products_site_id_sku_unique');
                $table->unique('slug');
                $table->unique('sku');
            });
        }

        // Users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('users_site_id_email_unique');
                $table->dropUnique('users_site_id_username_unique');
                $table->unique('email');
                $table->unique('username');
            });
        }
    }
};
