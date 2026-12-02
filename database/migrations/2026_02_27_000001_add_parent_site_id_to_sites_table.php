<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Thêm parent_site_id vào sites table để hỗ trợ phân cấp:
     * - main site: parent_site_id = null, main_site = true
     * - child site: parent_site_id = main_site.id
     * - grandchild site: parent_site_id = child_site.id
     *
     * Đồng thời cập nhật child_panel_enabled logic:
     * - Child sites có thể bật child_panel_enabled để tạo grandchild
     * - Grandchild sẽ dùng Cloudflare/cPanel của main site
     */
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            // parent_site_id: null = main site, có giá trị = child/grandchild
            $table->unsignedBigInteger('parent_site_id')->nullable()->after('main_site');
            $table->index('parent_site_id');
        });

        // Backfill: Gán parent_site_id cho các child sites hiện tại
        // Tìm main site
        $mainSite = \Illuminate\Support\Facades\DB::table('sites')
            ->where('main_site', true)
            ->first();

        if ($mainSite) {
            // Lấy các child panels đang active có created_site_id
            $childPanels = \Illuminate\Support\Facades\DB::table('child_panels')
                ->whereNotNull('created_site_id')
                ->get();

            foreach ($childPanels as $panel) {
                // Site được tạo từ child panel → parent là main site
                \Illuminate\Support\Facades\DB::table('sites')
                    ->where('id', $panel->created_site_id)
                    ->update(['parent_site_id' => $mainSite->id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropIndex(['parent_site_id']);
            $table->dropColumn('parent_site_id');
        });
    }
};
