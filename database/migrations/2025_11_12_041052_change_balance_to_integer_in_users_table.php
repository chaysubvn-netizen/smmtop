<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Chuyển đổi dữ liệu từ decimal sang integer (làm tròn)
            DB::statement('ALTER TABLE users MODIFY balance BIGINT DEFAULT 0');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Chuyển lại về decimal(15, 2)
            DB::statement('ALTER TABLE users MODIFY balance DECIMAL(15, 2) DEFAULT 0.00');
        });
    }
};
