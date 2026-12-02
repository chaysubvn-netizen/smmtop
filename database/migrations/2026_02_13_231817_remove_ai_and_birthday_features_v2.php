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
        // Drop AI and birthday related tables
        Schema::dropIfExists('birthday_gifts');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');

        // Remove columns from sites table
        Schema::table('sites', function (Blueprint $table) {
            $columns = [
                'gemini_api_key',
                'gemini_model',
                'gemini_enabled',
                'birthday_gift_amount'
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('sites', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        // Remove birthday from users table
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'birthday')) {
                $table->dropColumn('birthday');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Not implemented as we're cleaning up
    }
};
