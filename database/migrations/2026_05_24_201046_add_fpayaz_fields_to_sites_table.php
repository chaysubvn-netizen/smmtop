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
            $table->string('fpayaz_key', 255)->nullable()->after('mobile_footer_enabled');
            $table->string('fpayaz_secret_key', 255)->nullable()->after('fpayaz_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['fpayaz_key', 'fpayaz_secret_key']);
        });
    }
};
