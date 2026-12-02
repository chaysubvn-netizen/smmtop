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
            $table->boolean('child_panel_enabled')->default(false)->after('chatgpt_enabled');
            $table->integer('child_panel_monthly_price')->default(100000)->after('child_panel_enabled'); // VND
            $table->string('child_panel_nameserver1')->nullable()->after('child_panel_monthly_price');
            $table->string('child_panel_nameserver2')->nullable()->after('child_panel_nameserver1');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn([
                'child_panel_enabled',
                'child_panel_monthly_price',
                'child_panel_nameserver1',
                'child_panel_nameserver2',
            ]);
        });
    }
};
