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
        // 1. Get the main site ID
        $mainSite = DB::table('sites')->where('main_site', true)->where('is_active', true)->first();
        $siteId = $mainSite ? $mainSite->id : null;

        // 2. Add site_id to affiliate_configs table
        Schema::table('affiliate_configs', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 3. Add site_id to menus table
        Schema::table('menus', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 4. Add site_id to telegram_templates table
        Schema::table('telegram_templates', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 5. Add site_id to quick_replies table
        Schema::table('quick_replies', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 6. Update existing records with main site ID if it exists
        if ($siteId) {
            DB::table('affiliate_configs')->update(['site_id' => $siteId]);
            DB::table('menus')->update(['site_id' => $siteId]);
            DB::table('telegram_templates')->update(['site_id' => $siteId]);
            DB::table('quick_replies')->update(['site_id' => $siteId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('affiliate_configs', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });

        Schema::table('telegram_templates', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });

        Schema::table('quick_replies', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });
    }
};
