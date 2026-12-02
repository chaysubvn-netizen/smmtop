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
        // Rename ChatGPT columns to Gemini using raw SQL
        // MySQL/MariaDB syntax
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sites CHANGE chatgpt_api_key gemini_api_key VARCHAR(500) NULL');
            DB::statement('ALTER TABLE sites CHANGE chatgpt_model gemini_model VARCHAR(100) NULL');
            DB::statement('ALTER TABLE sites CHANGE chatgpt_enabled gemini_enabled TINYINT(1) DEFAULT 0');
        } else {
            // For other databases (PostgreSQL, SQLite, etc.)
            Schema::table('sites', function (Blueprint $table) {
                $table->renameColumn('chatgpt_api_key', 'gemini_api_key');
                $table->renameColumn('chatgpt_model', 'gemini_model');
                $table->renameColumn('chatgpt_enabled', 'gemini_enabled');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to ChatGPT columns
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sites CHANGE gemini_api_key chatgpt_api_key VARCHAR(500) NULL');
            DB::statement('ALTER TABLE sites CHANGE gemini_model chatgpt_model VARCHAR(100) NULL');
            DB::statement('ALTER TABLE sites CHANGE gemini_enabled chatgpt_enabled TINYINT(1) DEFAULT 0');
        } else {
            Schema::table('sites', function (Blueprint $table) {
                $table->renameColumn('gemini_api_key', 'chatgpt_api_key');
                $table->renameColumn('gemini_model', 'chatgpt_model');
                $table->renameColumn('gemini_enabled', 'chatgpt_enabled');
            });
        }
    }
};
