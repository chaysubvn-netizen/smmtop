<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            // Cloudflare
            $table->string('cloudflare_email')->nullable();
            $table->string('cloudflare_global_key')->nullable();
            $table->string('cloudflare_account_id')->nullable();
            $table->string('cloudflare_token')->nullable();
            $table->string('cloudflare_ip_host')->nullable();

            // cPanel
            $table->string('cpanel_host')->nullable();
            $table->string('cpanel_user')->nullable();
            $table->string('cpanel_pass')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn([
                'cloudflare_email',
                'cloudflare_global_key',
                'cloudflare_account_id',
                'cloudflare_token',
                'cloudflare_ip_host',
                'cpanel_host',
                'cpanel_user',
                'cpanel_pass',
            ]);
        });
    }
};
