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
            $table->string('seo_title')->nullable()->after('site_author');
            $table->text('custom_script_header')->nullable()->after('google_client_secret');
            $table->text('custom_script_body')->nullable()->after('custom_script_header');
            $table->text('custom_script_footer')->nullable()->after('custom_script_body');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['seo_title', 'custom_script_header', 'custom_script_body', 'custom_script_footer']);
        });
    }
};
