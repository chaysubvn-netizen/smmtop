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
        Schema::table('activity_logs', function (Blueprint $table) {
            // Add action field (for admin actions like admin_access, admin_update_user, etc.)
            if (!Schema::hasColumn('activity_logs', 'action')) {
                $table->string('action')->nullable()->after('activity_type');
            }
            
            // Add URL field to track which page was accessed
            if (!Schema::hasColumn('activity_logs', 'url')) {
                $table->text('url')->nullable()->after('user_agent');
            }
            
            // Add device field (mobile, tablet, desktop)
            if (!Schema::hasColumn('activity_logs', 'device')) {
                $table->string('device', 50)->nullable()->after('user_agent');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            if (Schema::hasColumn('activity_logs', 'action')) {
                $table->dropColumn('action');
            }
            if (Schema::hasColumn('activity_logs', 'url')) {
                $table->dropColumn('url');
            }
            if (Schema::hasColumn('activity_logs', 'device')) {
                $table->dropColumn('device');
            }
        });
    }
};
