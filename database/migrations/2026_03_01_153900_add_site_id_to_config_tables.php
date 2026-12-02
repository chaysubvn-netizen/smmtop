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

        // 2. Add site_id to deposit_milestones table
        Schema::table('deposit_milestones', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 3. Add site_id to deposit_configs table 
        Schema::table('deposit_configs', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 4. Add site_id to user_levels table
        Schema::table('user_levels', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 5. Add site_id to level_price_defaults table
        Schema::table('level_price_defaults', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable()->after('id');
            $table->index('site_id');
        });

        // 6. Update existing records with main site ID if it exists
        if ($siteId) {
            DB::table('deposit_milestones')->update(['site_id' => $siteId]);
            DB::table('deposit_configs')->update(['site_id' => $siteId]);
            DB::table('user_levels')->update(['site_id' => $siteId]);
            DB::table('level_price_defaults')->update(['site_id' => $siteId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deposit_milestones', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });

        Schema::table('deposit_configs', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });

        Schema::table('user_levels', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });

        Schema::table('level_price_defaults', function (Blueprint $table) {
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });
    }
};
