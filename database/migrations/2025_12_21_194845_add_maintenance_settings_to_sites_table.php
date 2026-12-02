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
        Schema::table('sites', function (Blueprint $table) {
            $table->boolean('maintenance_enabled')->default(false)->after('custom_landing_template');
            $table->integer('max_maintenance_login_attempts_ip')->nullable()->default(10)->after('maintenance_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['maintenance_enabled', 'max_maintenance_login_attempts_ip']);
        });
    }
};
