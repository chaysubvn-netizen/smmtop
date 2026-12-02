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
            $table->text('landing_hero_badge')->nullable()->after('enable_landing_page');
            $table->text('landing_hero_title')->nullable()->after('landing_hero_badge');
            $table->text('landing_hero_subtitle')->nullable()->after('landing_hero_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['landing_hero_badge', 'landing_hero_title', 'landing_hero_subtitle']);
        });
    }
};
