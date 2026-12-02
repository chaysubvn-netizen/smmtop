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
            $table->integer('max_register_accounts_per_ip')->nullable()->default(null)->after('max_admin_panel_attempts_ip');
            $table->string('cron_job_secret')->nullable()->default(null)->after('max_register_accounts_per_ip');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['max_register_accounts_per_ip', 'cron_job_secret']);
        });
    }
};
