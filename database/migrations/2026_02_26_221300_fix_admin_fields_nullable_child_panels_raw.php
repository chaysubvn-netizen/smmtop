<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration 
{
    /**
     * Fix: dùng raw SQL thay vì ->change() để tránh cần doctrine/dbal
     * Cho phép admin_username, admin_password, admin_email, admin_phone là nullable
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_username` VARCHAR(255) NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_password` VARCHAR(255) NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_email` VARCHAR(255) NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_phone` VARCHAR(20) NULL DEFAULT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_username` VARCHAR(255) NOT NULL");
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_password` VARCHAR(255) NOT NULL");
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_email` VARCHAR(255) NOT NULL");
        DB::statement("ALTER TABLE `child_panels` MODIFY COLUMN `admin_phone` VARCHAR(20) NOT NULL");
    }
};
