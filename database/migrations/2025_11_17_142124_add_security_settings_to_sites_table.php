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
            // Bảo vệ chống Brute Force
            $table->integer('max_login_attempts_ip')->default(20)->after('modal_notification_enabled');
            $table->integer('max_login_attempts_account')->default(100000000)->after('max_login_attempts_ip');
            $table->integer('max_api_key_attempts_ip')->default(20)->after('max_login_attempts_account');
            $table->integer('max_2fa_attempts_ip')->default(10)->after('max_api_key_attempts_ip');
            $table->integer('max_otp_attempts_ip')->default(10)->after('max_2fa_attempts_ip');
            $table->integer('max_deposit_attempts_ip')->default(10)->after('max_otp_attempts_ip');
            $table->integer('max_password_reset_attempts_ip')->default(10)->after('max_deposit_attempts_ip');
            $table->integer('max_api_whitelist_attempts_ip')->default(10)->after('max_password_reset_attempts_ip');
            
            // Kiểm soát truy cập
            $table->integer('max_admin_panel_attempts_ip')->default(5)->after('max_api_whitelist_attempts_ip');
            $table->boolean('admin_single_ip')->default(false)->after('max_admin_panel_attempts_ip');
            $table->boolean('admin_single_device')->default(false)->after('admin_single_ip');
            $table->boolean('client_single_device')->default(false)->after('admin_single_device');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn([
                'max_login_attempts_ip',
                'max_login_attempts_account',
                'max_api_key_attempts_ip',
                'max_2fa_attempts_ip',
                'max_otp_attempts_ip',
                'max_deposit_attempts_ip',
                'max_password_reset_attempts_ip',
                'max_api_whitelist_attempts_ip',
                'max_admin_panel_attempts_ip',
                'admin_single_ip',
                'admin_single_device',
                'client_single_device',
            ]);
        });
    }
};
