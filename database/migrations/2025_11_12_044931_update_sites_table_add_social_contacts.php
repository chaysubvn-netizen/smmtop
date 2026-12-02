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
            // Drop admin_address column
            $table->dropColumn('admin_address');
            
            // Add social contact fields
            $table->string('admin_facebook')->nullable()->after('admin_phone');
            $table->string('admin_zalo')->nullable()->after('admin_facebook');
            $table->string('admin_telegram')->nullable()->after('admin_zalo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            // Drop social contact fields
            $table->dropColumn(['admin_facebook', 'admin_zalo', 'admin_telegram']);
            
            // Add back admin_address
            $table->text('admin_address')->nullable()->after('admin_phone');
        });
    }
};
