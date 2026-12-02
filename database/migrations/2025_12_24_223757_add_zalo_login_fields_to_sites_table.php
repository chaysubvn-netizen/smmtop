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
            $table->boolean('zalo_login_enabled')->default(false)->after('google_client_secret');
            $table->string('zalo_app_id')->nullable()->after('zalo_login_enabled');
            $table->string('zalo_secret_key')->nullable()->after('zalo_app_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['zalo_login_enabled', 'zalo_app_id', 'zalo_secret_key']);
        });
    }
};
