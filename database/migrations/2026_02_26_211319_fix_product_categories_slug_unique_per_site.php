<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Vấn đề: slug trong product_categories có unique toàn cục,
     * gây lỗi khi nhiều site có category cùng slug (ví dụ: "manh-dev").
     *
     * Giải pháp: Xóa unique index cũ trên slug đơn, tạo unique composite (site_id, slug).
     */
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            // Xóa unique index cũ trên slug đơn
            $table->dropUnique(['slug']);

            // Tạo unique composite index (site_id, slug)
            // Cho phép nhiều site có cùng slug, nhưng trong cùng một site thì slug phải unique
            $table->unique(['site_id', 'slug'], 'product_categories_site_id_slug_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            // Xóa composite unique
            $table->dropUnique('product_categories_site_id_slug_unique');

            // Khôi phục unique trên slug đơn
            $table->unique('slug');
        });
    }
};
