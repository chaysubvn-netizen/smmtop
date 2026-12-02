<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sửa unique constraint cho user_levels và level_price_defaults để hỗ trợ multi-site.
     * Mỗi site có thể có bộ user_levels và level_price_defaults riêng.
     */
    public function up(): void
    {
        // 1. Fix user_levels
        if (Schema::hasTable('user_levels')) {
            Schema::table('user_levels', function (Blueprint $table) {
                try {
                    $table->dropUnique('user_levels_name_unique');
                } catch (\Exception $e) {
                    try {
                        $table->dropUnique(['name']);
                    } catch (\Exception $e2) {}
                }
                $table->unique(['site_id', 'name'], 'user_levels_site_id_name_unique');
            });
        }

        // 2. Fix level_price_defaults (cùng vấn đề khi cài site con)
        if (Schema::hasTable('level_price_defaults')) {
            Schema::table('level_price_defaults', function (Blueprint $table) {
                try {
                    $table->dropUnique('level_price_defaults_level_unique');
                } catch (\Exception $e) {
                    try {
                        $table->dropUnique(['level']);
                    } catch (\Exception $e2) {}
                }
                $table->unique(['site_id', 'level'], 'level_price_defaults_site_id_level_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('user_levels')) {
            Schema::table('user_levels', function (Blueprint $table) {
                $table->dropUnique('user_levels_site_id_name_unique');
                $table->unique('name', 'user_levels_name_unique');
            });
        }
        if (Schema::hasTable('level_price_defaults')) {
            Schema::table('level_price_defaults', function (Blueprint $table) {
                $table->dropUnique('level_price_defaults_site_id_level_unique');
                $table->unique('level', 'level_price_defaults_level_unique');
            });
        }
    }
};
