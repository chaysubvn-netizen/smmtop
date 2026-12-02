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
        Schema::table('telegram_templates', function (Blueprint $table) {
            $table->dropUnique('telegram_templates_type_unique');
            $table->unique(['type', 'site_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telegram_templates', function (Blueprint $table) {
            $table->dropUnique(['type', 'site_id']);
            $table->unique('type');
        });
    }
};
