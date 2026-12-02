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
        Schema::table('providers', function (Blueprint $table) {
            if (!Schema::hasColumn('providers', 'site_id')) {
                $table->unsignedBigInteger('site_id')->nullable()->after('id');
                $table->index('site_id');
            }
        });

        // Cập nhật site_id cho các providers hiện có (gán cho main site)
        $mainSite = \App\Models\Site::where('main_site', true)->first();
        if ($mainSite) {
            \Illuminate\Support\Facades\DB::table('providers')
                ->whereNull('site_id')
                ->update(['site_id' => $mainSite->id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            //
        });
    }
};
