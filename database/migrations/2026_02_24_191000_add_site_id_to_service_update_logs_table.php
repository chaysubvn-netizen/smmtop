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
        if (Schema::hasTable('service_update_logs')) {
            Schema::table('service_update_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('service_update_logs', 'site_id')) {
                    $table->unsignedBigInteger('site_id')->nullable()->after('id');
                    $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');
                    $table->index('site_id');
                }
            });

            // Backfill existing logs with the main site ID if they exist
            $mainSite = \App\Models\Site::where('main_site', true)->first();
            if ($mainSite) {
                \Illuminate\Support\Facades\DB::table('service_update_logs')
                    ->whereNull('site_id')
                    ->update(['site_id' => $mainSite->id]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('service_update_logs')) {
            Schema::table('service_update_logs', function (Blueprint $table) {
                if (Schema::hasColumn('service_update_logs', 'site_id')) {
                    $table->dropForeign(['site_id']);
                    $table->dropIndex(['site_id']);
                    $table->dropColumn('site_id');
                }
            });
        }
    }
};
