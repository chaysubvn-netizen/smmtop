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
        $tables = [
            'product_categories',
            'products',
            'product_items',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (!Schema::hasColumn($tableName, 'site_id')) {
                        $table->unsignedBigInteger('site_id')->nullable()->after('id');
                        $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');
                        $table->index('site_id');
                    }
                });

                // Backfill existing records with the main site ID
                $mainSite = \App\Models\Site::where('main_site', true)->first();
                if ($mainSite) {
                    \Illuminate\Support\Facades\DB::table($tableName)
                        ->whereNull('site_id')
                        ->update(['site_id' => $mainSite->id]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'product_categories',
            'products',
            'product_items',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) {
                    if (Schema::hasColumn($table->getTable(), 'site_id')) {
                        $table->dropForeign(['site_id']);
                        $table->dropIndex(['site_id']);
                        $table->dropColumn('site_id');
                    }
                });
            }
        }
    }
};
